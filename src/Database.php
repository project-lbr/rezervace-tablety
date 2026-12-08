<?php

declare(strict_types=1);

/**
 * Připojení k databázi přes PDO.
 *
 * PDO je standardní rozhraní PHP pro práci s databází. Tato třída ho obaluje,
 * aby se připojení vytvářelo na jednom místě a aby se dotazy daly psát krátce.
 *
 * Metody používají připravené dotazy: text SQL a hodnoty se databázi posílají
 * odděleně, takže hodnota nemůže změnit význam dotazu (útok SQL injection).
 * Platí to ale jen pro hodnoty předané v poli $params. Dotaz poskládaný
 * spojováním řetězců ("... WHERE id = " . $id) je zranitelný, i když ho
 * spustíte přes tuto třídu.
 *
 * Parametrem nejde předat název tabulky, název sloupce ani směr řazení.
 * Pro ORDER BY proto vybírejte z pevného seznamu povolených hodnot.
 */
class Database
{
    private PDO $pdo;

    public function __construct(
        string $host,
        string $name,
        string $user,
        // Díky této značce PHP 8.2 a novější nevypíše heslo do chybové hlášky,
        // když se připojení nepovede. PHP 8.1 značku ignoruje.
        #[\SensitiveParameter]
        string $pass,
        string $charset = 'utf8mb4',
        int $port = 3306
    ) {
        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset={$charset}";

        $options = [
            // Chyby databáze vyhazují výjimku, místo aby se tiše ignorovaly
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            // Výsledky se vrací jako asociativní pole
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Text dotazu a hodnoty se databázi posílají opravdu odděleně.
            // Bez tohoto nastavení by je PDO samo skládalo do jednoho textu už v PHP.
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        $this->pdo = new PDO($dsn, $user, $pass, $options);
    }

    /**
     * Spustí dotaz s parametry a vrátí PDOStatement.
     *
     * Příklad:
     *   $db->run('SELECT * FROM zarizeni WHERE stav = ?', ['v_provozu']);
     *   $db->run('SELECT * FROM zarizeni WHERE stav = :stav', ['stav' => 'v_provozu']);
     *
     * Otazníky a pojmenované parametry v jednom dotazu nemíchejte a každý
     * pojmenovaný parametr použijte jen jednou.
     *
     * Seznam hodnot pro IN (...) potřebuje tolik otazníků, kolik je hodnot. Do textu
     * dotazu se vkládají jen otazníky, nikdy hodnoty:
     *   $ids = array_values(array_map('intval', $ids));
     *   $otazniky = implode(',', array_fill(0, count($ids), '?'));
     *   $db->all("SELECT * FROM zarizeni WHERE id IN ($otazniky)", $ids);
     * Funkce array_values() je tu nutná: poziční parametry musí být číslované
     * od nuly bez mezer, což po array_filter() nebo array_unique() neplatí.
     * Pro prázdné pole dotaz nespouštějte, IN () je chyba syntaxe.
     *
     * Počet změněných nebo smazaných řádků:
     *   $pocet = $db->run('DELETE FROM zarizeni WHERE id = ?', [$id])->rowCount();
     * U příkazu UPDATE se počítají jen řádky, kde se hodnota opravdu změnila.
     */
    public function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);

        // Parametry se vážou podle typu: číslo dorazí do databáze jako číslo,
        // null jako NULL, true a false jako 1 a 0. Hodnoty z formuláře jsou vždy
        // text, číslo z nich udělejte přetypováním: (int) input($_GET, 'strana').
        foreach ($params as $key => $value) {
            if (is_array($value)) {
                throw new InvalidArgumentException(
                    'Parametr dotazu nemůže být pole. Pro IN (...) viz příklad v komentáři metody run().'
                );
            }

            $type = match (true) {
                is_int($value) => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                is_null($value) => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };

            // Poziční parametry (?) se číslují od 1, pojmenované (:nazev) podle klíče
            $stmt->bindValue(is_int($key) ? $key + 1 : $key, $value, $type);
        }

        $stmt->execute();

        return $stmt;
    }

    /** Vrátí všechny řádky dotazu jako pole. */
    public function all(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    /** Vrátí první řádek dotazu, nebo null. */
    public function one(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Vrátí ID záznamu vloženého posledním příkazem INSERT.
     *
     * Volejte hned po něm a hodnotu si uložte do proměnné. Po dalším dotazu
     * už může vracet nulu.
     */
    public function lastId(): int
    {
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Zpřístupní PDO přímo, pokud budete potřebovat transakce.
     *
     * Transakce se hodí tam, kde jedna akce zapisuje do více tabulek a nesmí
     * zůstat napůl hotová:
     *
     *   $db->pdo()->beginTransaction();
     *   try {
     *       // první INSERT, $id = $db->lastId(), další INSERTy
     *       $db->pdo()->commit();
     *   } catch (Throwable $e) {
     *       $db->pdo()->rollBack();
     *       throw $e;
     *   }
     */
    public function pdo(): PDO
    {
        return $this->pdo;
    }
}

# Šablony

Sem patří soubory, které generují HTML: hlavička, patička, navigace,
výpis seznamu, detail záznamu, formuláře.

Smyslem oddělení je, aby v těchto souborech bylo co nejméně logiky
a ve skriptech, které zpracovávají data, co nejméně HTML. Dotazy do databáze
do šablon nepatří.

Stránky aplikace, které se otevírají v prohlížeči, patří do složky `public/`,
jedna stránka je jeden soubor. Stránka zpracuje vstup, načte data a nakonec
vloží šablonu. Všechny stránky držte v jedné složce a odkazujte mezi nimi relativně
(`rezervace.php`, `css/style.css`). Adresy začínající lomítkem ve složce `htdocs`
nefungují: míří do kořene serveru (`http://localhost/`), ne do složky projektu.

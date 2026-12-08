"""
Vykreslí ER diagram databáze do docs/schema.png.

Zdroj obrázku, aby šel po změně db/schema.sql snadno přegenerovat:
    python3 docs/schema.py
Potřebuje jen knihovnu matplotlib.
"""

from pathlib import Path

import matplotlib

matplotlib.use("Agg")
import matplotlib.pyplot as plt
from matplotlib.patches import FancyBboxPatch

# Entity: název, pozice levého horního rohu (x, y), atributy (název, typ, klíč)
ENTITY = {
    "uzivatel": ((0.4, 9.2), [
        ("id", "INT UNSIGNED", "PK"),
        ("jmeno", "VARCHAR(60)", ""),
        ("prijmeni", "VARCHAR(60)", ""),
        ("email", "VARCHAR(190)", "UQ"),
        ("heslo_hash", "VARCHAR(255)", ""),
        ("role", "ENUM(ucitel, spravce)", ""),
        ("aktivni", "TINYINT(1)", ""),
        ("vytvoreno", "DATETIME", ""),
    ]),
    "rezervace": ((7.4, 9.2), [
        ("id", "INT UNSIGNED", "PK"),
        ("uzivatel_id", "INT UNSIGNED", "FK"),
        ("zacatek", "DATETIME", ""),
        ("konec", "DATETIME", ""),
        ("trida", "VARCHAR(20)", ""),
        ("ucel", "VARCHAR(255)", ""),
        ("vytvoreno", "DATETIME", ""),
        ("zruseno_v", "DATETIME NULL", ""),
        ("zrusil_id", "INT UNSIGNED NULL", "FK"),
    ]),
    "rezervace_zarizeni": ((7.4, 3.6), [
        ("rezervace_id", "INT UNSIGNED", "PK, FK"),
        ("zarizeni_id", "INT UNSIGNED", "PK, FK"),
    ]),
    "zarizeni": ((14.0, 4.6), [
        ("id", "INT UNSIGNED", "PK"),
        ("inventarni_cislo", "VARCHAR(30)", "UQ"),
        ("nazev", "VARCHAR(100)", ""),
        ("model", "VARCHAR(100)", ""),
        ("stav", "ENUM(v_provozu, v_oprave, vyrazene)", ""),
        ("poznamka", "TEXT NULL", ""),
        ("vytvoreno", "DATETIME", ""),
        ("upraveno", "DATETIME", ""),
    ]),
}

SIRKA = 4.9
VYSKA_RADKU = 0.42
VYSKA_HLAVICKY = 0.55

BARVA_HLAVICKY = "#1f5fa8"
BARVA_LINKY = "#3b4656"


def nakresli_entitu(ax, nazev, x, y, atributy):
    """Nakreslí tabulku a vrátí její obdélník (x, y_dole, šířka, výška)."""
    vyska = VYSKA_HLAVICKY + VYSKA_RADKU * len(atributy) + 0.15
    y_dole = y - vyska

    ax.add_patch(FancyBboxPatch((x, y_dole), SIRKA, vyska, boxstyle="round,pad=0,rounding_size=0.12",
                                facecolor="white", edgecolor=BARVA_LINKY, linewidth=1.4))
    ax.add_patch(FancyBboxPatch((x, y - VYSKA_HLAVICKY), SIRKA, VYSKA_HLAVICKY,
                                boxstyle="round,pad=0,rounding_size=0.12",
                                facecolor=BARVA_HLAVICKY, edgecolor=BARVA_LINKY, linewidth=1.4))
    ax.text(x + SIRKA / 2, y - VYSKA_HLAVICKY / 2, nazev, ha="center", va="center",
            color="white", fontsize=12, fontweight="bold")

    for i, (sloupec, typ, klic) in enumerate(atributy):
        yy = y - VYSKA_HLAVICKY - 0.08 - VYSKA_RADKU * (i + 0.5)
        tucne = "PK" in klic
        ax.text(x + 0.15, yy, klic, ha="left", va="center", fontsize=8, color="#b3261e" if klic else "black",
                fontweight="bold")
        ax.text(x + 0.95, yy, sloupec, ha="left", va="center", fontsize=10,
                fontweight="bold" if tucne else "normal", style="italic" if "FK" in klic and not tucne else "normal")
        ax.text(x + SIRKA - 0.15, yy, typ, ha="right", va="center", fontsize=8, color="#5b6575")

    return x, y_dole, SIRKA, vyska


def main():
    fig, ax = plt.subplots(figsize=(19.5, 10.5))
    ax.set_xlim(0, 19.3)
    ax.set_ylim(0.2, 10.4)
    ax.axis("off")

    obdelniky = {nazev: nakresli_entitu(ax, nazev, *poz, atr) for nazev, (poz, atr) in ENTITY.items()}

    def vztah(body, popis_od, popis_do, text, text_poz):
        xs, ys = zip(*body)
        ax.plot(xs, ys, color=BARVA_LINKY, linewidth=1.5)
        ax.text(*popis_od[0], popis_od[1], fontsize=11, fontweight="bold", ha="center", va="center")
        ax.text(*popis_do[0], popis_do[1], fontsize=11, fontweight="bold", ha="center", va="center")
        ax.text(*text_poz, text, fontsize=9.5, ha="center", va="center", color="#1d2430",
                bbox=dict(facecolor="#f4f6f9", edgecolor="none", pad=2))

    # uzivatel 1 —— N rezervace (vytváří), přes uzivatel_id
    y1 = 9.2 - VYSKA_HLAVICKY - 0.08 - VYSKA_RADKU * 0.5
    y2 = 9.2 - VYSKA_HLAVICKY - 0.08 - VYSKA_RADKU * 1.5
    vztah([(5.3, y1), (7.4, y2)], ((5.45, y1 + 0.25), "1"), ((7.25, y2 + 0.25), "N"),
          "vytváří (uzivatel_id)", (6.35, y1 + 0.62))

    # uzivatel 0..1 —— N rezervace (zrušil), přes zrusil_id
    yz = 9.2 - VYSKA_HLAVICKY - 0.08 - VYSKA_RADKU * 8.5
    vztah([(5.3, y1 - 0.9), (6.35, y1 - 0.9), (6.35, yz), (7.4, yz)],
          ((5.6, y1 - 0.65), "0..1"), ((7.25, yz + 0.25), "N"), "zrušil\n(zrusil_id)", (6.35, (y1 - 0.9 + yz) / 2))

    # rezervace 1 —— N rezervace_zarizeni
    rx, ry, rw, rh = obdelniky["rezervace"]
    vx, vy, vw, vh = obdelniky["rezervace_zarizeni"]
    vztah([(rx + rw / 2, ry), (vx + vw / 2, vy + vh)], ((rx + rw / 2 + 0.25, ry - 0.25), "1"),
          ((vx + vw / 2 + 0.3, vy + vh + 0.25), "1..N"), "obsahuje", (rx + rw / 2, (ry + vy + vh) / 2))

    # zarizeni 1 —— N rezervace_zarizeni
    zx, zy, zw, zh = obdelniky["zarizeni"]
    yv = vy + vh - VYSKA_HLAVICKY - 0.08 - VYSKA_RADKU * 1.5
    vztah([(vx + vw, yv), (zx, yv)], ((vx + vw + 0.25, yv + 0.25), "N"), ((zx - 0.2, yv + 0.25), "1"),
          "je v", ((vx + vw + zx) / 2, yv - 0.3))

    ax.text(0.4, 10.15, "Rezervace tabletů: ER diagram databáze rezervace_tablety", fontsize=15, fontweight="bold")
    ax.text(0.4, 9.75, "rezervace ↔ zarizeni je vztah M:N přes vazební tabulku rezervace_zarizeni. "
            "Správce je uzivatel s role = spravce.", fontsize=10, color="#5b6575")

    poznamky = [
        "PK primární klíč · FK cizí klíč · UQ unikátní hodnota",
        "CHECK (konec > zacatek) v tabulce rezervace",
        "Zrušení = vyplněné zruseno_v a zrusil_id, záznam se nemaže",
        "FK z rezervace na uzivatel a z vazby na zarizeni: ON DELETE RESTRICT",
        "FK z vazby na rezervace: ON DELETE CASCADE",
        "Indexy: rezervace(zacatek, konec), rezervace_zarizeni(zarizeni_id)",
    ]
    for i, text in enumerate(poznamky):
        ax.text(0.4, 2.6 - i * 0.38, "• " + text, fontsize=9.5, color="#1d2430")

    vystup = Path(__file__).with_name("schema.png")
    fig.savefig(vystup, dpi=110, bbox_inches="tight", facecolor="#f4f6f9")
    print(f"Uloženo: {vystup}")


if __name__ == "__main__":
    main()

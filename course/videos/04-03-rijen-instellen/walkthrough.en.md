# Setting up rows

Every row in the content builder has a few settings that decide how it looks: the background color, the space above the row and the vertical alignment. On top of that, you set the mobile order per column. Here you read what each setting does and when to use it.

## Background color

Under **Background color** you pick a color swatch. The striped swatch means: no background (the default). Which colors there are depends on your site's design.

![The Background color setting with the striped and the light gray swatch](screenshots/en/03-achtergrondkleur.png)
<!-- screenshot: row expanded on the English page "Walking in the Kempen", Background color with swatches; light gray selected, preview on the right with the gray band -->

Why a background?

- A long page feels lighter when you break it into parts.
- Rows that belong together get the same color: that's how you group a theme.

> **Tip:** Alternate, but "don't turn it into a coloring book". One or two colored bands per page is often enough.

A row with an **FAQ** column has no background color: the setting disappears as soon as you put an FAQ in the row.

## Space above

Between two rows there's a narrow **Space above** bar, with the options **Auto**, **Close**, **Normal** and **Extra**. The first row doesn't have it.

- **Auto** (default): the site decides. If none of the row's columns has a title, the row carries on from the row above and moves up closer. If it has a title, a new part starts and it gets the normal space. A hidden title (see **Show title** in *Text and image*) doesn't count.
- **Close**: close to the row above.
- **Normal**: the usual space.
- **Extra**: more space, e.g. to start a new chapter.

![The Space above bar between two rows, with the four options](screenshots/en/03-ruimte-boven.png)
<!-- screenshot: two collapsed rows with the Space above bar between them; highlight Auto -->

The space only applies between rows with **the same background**. If the row above has another color, every row already has its own margin and the bar shows **Not available: the row above has another background**. That updates straight away when you change a color or move a row.

## Vertical alignment

If the columns of a row have different heights, e.g. a short text next to a tall portrait photo, **Vertical alignment** sets where the shorter column sits: **Top**, **Center** or **Bottom**.

## Mobile order

On a phone the columns are stacked, from left to right by default. Want another order?

1. Open the column you want to move.
2. Go to the **Mobile** tab.
3. Under **Mobile order**, pick a position: **1**, **2** or **3**. **Auto** keeps the left-to-right order.

![The Mobile tab of a column with the Mobile order setting](screenshots/en/03-volgorde-mobiel.png)
<!-- screenshot: image column open, Mobile tab, Mobile order = 1; preview in the mobile view with the photo above the text -->

An example: the photo is on the right on a computer, but you want it above the text on a phone? Set the image column to **1**. The Team column doesn't have this setting: it's always alone in its row.

> **Tip:** Check your changes in the live preview, in the mobile view too.

## Frequently asked questions

- **Do we have to pick all the colors ourselves?** No. Without a choice, the row gets the default background. Color is a choice per row, not a must.
- **Can I make the space between two colored rows smaller?** Not if the colors differ: then every row has its own margin.

## See also

- Adding a row and picking a layout
- Managing rows and columns
- Text and image (Show title)

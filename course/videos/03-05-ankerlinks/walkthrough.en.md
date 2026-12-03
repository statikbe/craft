# Linking to a block with anchors

With an anchor you don't link to the top of a page, but straight to one block on it, for example to "Parking" on the page "Practical info". Here you read how a block gets an anchor, how you link to it and what to watch out for.

## What is an anchor?

An anchor is a bit after a page's address, with a hash in front of it: `…/practical-info#parking`. When a visitor clicks a link like that, the page opens and scrolls straight to that block.

Every column with a title, like a text column, an FAQ or a call to action, automatically gets an anchor based on that title.

## A column's anchor

Open a column. Below the **Title** field you see the anchor, for example **Anchor: #parking**, with **Edit** next to it.

![A column's title field with Anchor: #parking below it and the Edit button](screenshots/en/01-anker.png)
<!-- screenshot: panel of the column "Parking" on the English page "Practical info", title and anchor line with the two copy buttons; highlight the anchor line and buttons -->

How the anchor behaves:

- **As long as the block is new** (never live, or only in a draft), the anchor follows the title. Change the title, and the anchor changes with it.
- **Once the block is live**, the anchor stays the same, even if you change the title later. That way links to this block keep working.

## Changing the anchor yourself

1. Click **Edit** next to the anchor.
2. Type a new anchor, for example a shorter version.
3. Click **Apply**, or **Cancel** to leave it as it was.

An empty anchor falls back to the title.

> **Note:** If you change the anchor of a block that's already live, links that use the old anchor stop working. So change it before you link to it.

## Linking from another page

1. Add a link (see *Adding a button or link*) and pick the type **Entry**.
2. Click **Choose**, select the page and click **Select**.
3. Next to the chosen page, a dropdown appears with **— No anchor —** and all the anchors on that page, in order.
4. Pick the block.

If you later pick another page, the chosen anchor is cleared. If a chosen anchor no longer exists on the page, it's marked as **not found** in the list.

![A link to Practical info with the anchor dropdown open](screenshots/en/02-anker-andere-pagina.png)
<!-- screenshot: Link field, type Entry, page Practical info chosen, anchor list open with Parking, Public transport, Accessibility -->

## Linking to a block on the same page

1. Add a link and pick the type **URL/Anchor**.
2. Below the field there's a dropdown **— Anchor on this page —**.
3. Pick the block. The address becomes `#accessibility`, and the label gets the block's title, unless you typed a label yourself.

The list shows the page as it was saved when you opened it. A block you just added only shows up after you've saved the page and opened it again.

## The copy buttons

Next to a column's title and anchor are two small buttons:

| Button | Copies | Handy for |
|---|---|---|
| **Link icon** after the title | The full link: the page's address + anchor | An email, newsletter or social media post |
| **Anchor icon** on the anchor line | Only `#anchor` | A link in the text on the same page |

You see a message like **Link copied to clipboard.**

## Testing

Save the page and click **View**. Click your link: the page should open at the right block. Ideally test through **View**, on the full page.

> **Tip:** If a block you link to disappears, or its anchor changes, the link check reports a warning "Anchor not found on the page" (see *Finding broken links*).

> **Tip:** Do you often link to anchors because a page is so long? Then better to spread the content over a few shorter pages.

## Frequently asked questions

- **What do those little icons by the title do?** They copy the link to this block, or only the anchor. You don't see them on the site.
- **Can I link to a part of a page from a button or a card?** From a button, yes: pick the page, then the anchor. A card always links to the page itself.
- **Is this the same as a page navigation?** No. Some sites have a list of links to the page's blocks at the top; that works with the same anchors, but isn't standard.
- **I changed the title, why does the anchor stay the old one?** Because the block was already live: that way existing links don't break. Change the anchor yourself if you really need to.

## See also

- Adding a button or link
- Finding broken links
- Seeing your work as you go: Preview and View

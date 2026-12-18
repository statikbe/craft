# Finding broken links

A link can break without you changing anything on your own page: a colleague disables a page, a file gets deleted, another website moves. The site checks all the links in your content and reports what no longer works. Here you read where to find those reports and what to do with them.

## What gets checked?

All the links in your content: buttons in **Links**, links in texts, in rows and columns, in the Hero and in the general content like the footer. There are two kinds of reports.

**Broken**: the link no longer works.

- to a page that's been deleted, disabled or expired, or is in the trash;
- to a deleted file;
- to an address on your own site that no longer exists;
- to a website whose domain doesn't exist, or a page that no longer exists.

**Warning**: the link works, but could be better.

- to a page that isn't published yet;
- to an address that redirects: better to link to the page itself;
- to a page that has moved permanently: update the link;
- to an anchor that isn't (or is no longer) on the page (see *Linking to a block with anchors*);
- an invalid email address or phone number.

Links to pages on your own site that you pick with **Entry** keep working when you change that page's title or slug.

## The Links panel

In a page's sidebar you find the **Links** panel. It shows the broken links and warnings of that page, with the reason and the location: the row, the column and the field the link is in. Next to the title is the number of broken links, also when you collapse the panel.

The panel looks at the page as you're editing it, including changes you haven't saved yet. A few seconds after you type, it updates.

![The Links panel in the sidebar with two broken links: an external page that no longer exists and a link to a disabled page](screenshots/en/01-paneel-links.png)
<!-- screenshot: sidebar on the English page "Children's walks" with the Links panel, one broken link (reason Disabled) with its location; highlight the number next to the title -->

### Fixing a broken link

1. Read in the panel where the link is.
2. Open that column and pick another target, or remove the link.
3. A moment later the line disappears from the panel. Save the page.

## The warning on save

If you save a page with broken links, a message appears like "This page has 1 broken link: … See the Links panel." The page **is still saved**: after all, a link can break without you doing anything wrong. Do check it straight away, though. Warnings don't give a message on save.

![The message about broken links after saving a page](screenshots/en/02-melding.png)
<!-- screenshot: message after Save with "This page has 1 broken link"; highlight the message -->

## The Broken links widget

For an overview of the whole site, your dashboard has the **Broken links** widget. Not there (any more)? Add it:

1. Go to **Dashboard** and click **New widget**.
2. Pick **Broken links**.
3. In the settings, choose how many pages it shows, and whether it also shows pages that only have warnings.

The widget shows every page with broken links, with the reason and the location, and a link to edit the page. You only see the pages you're allowed to edit.

![The Broken links widget on the dashboard](screenshots/en/03-widget.png)
<!-- screenshot: Dashboard with the Broken links widget, two pages; highlight the widget -->

## Ignoring a link

Sometimes a report is wrong. Some websites block automatic checks, or a link is like that on purpose. Then you can ignore it:

- in the **Links** panel, with **Ignore** next to that link;
- or under **Utilities** > **Link Checker**, if you have access to it. There you see all the problems on the site, you can filter and export a CSV, and at the bottom you see the ignored links with **Stop ignoring**.

The site no longer reports an ignored link anywhere, not on other pages either.

> **Note:** Only ignore links you're sure work. If an ignored link really breaks later, the site won't report it any more.

## Good to know

- The site checks a new or changed page shortly after you save. It can take a while before it shows up in the widget.
- Links to other websites are checked in the background, a few times with some time in between. Only when a page fails several times does the link count as broken.
- A link in a disabled row doesn't count: it isn't on the site.

> **Tip:** Check the widget regularly, for example every month, and certainly after you've disabled or deleted pages.

## Frequently asked questions

- **I didn't change anything, why is my link broken?** Someone deleted or disabled the page or file behind it, or another website changed.
- **Do I have to fix every warning?** Not necessarily, but it's better. A link to a redirect works, but is slower; a link to a missing anchor opens at the top of the page.
- **Why is a page still in the widget when I've already fixed the link?** The list is updated after you save. Refresh the page after a few minutes.

## See also

- Adding a button or link
- Linking to a block with anchors
- Live, disabled and scheduled
- Following up 404s and making redirects

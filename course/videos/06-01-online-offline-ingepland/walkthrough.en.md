# Live, disabled and scheduled

A page isn't always online right away, and it doesn't always have to stay there either. Here you read how to put a page online and take it offline, how to make it appear or disappear at a moment you choose, and what happens when the site refuses to publish.

## The status in the overview
In every overview of pages, news or events there's a little dot next to the title:

| Dot | Status | Meaning |
|---|---|---|
| green | **Live** | everyone sees the page |
| orange | **Pending** | the post date is in the future; the page goes live by itself then |
| red | **Expired** | the expiry date has passed; the page is offline |
| empty | **Disabled** | you took the page offline yourself |

![The overview of pages with the four statuses](screenshots/en/01-statussen.png)
<!-- screenshot: Content > Pages in the English control panel with a page per status; highlight the dots -->

## Putting a page online or offline
1. Open the page.
2. On the right, under **Sites**, turn the switch for the language off (offline) or on (online), for example **EN**.
3. Click **Save**.

A disabled page is kept in full, with all its content. Turn it back on and it's there again just like before. On a multilingual site you turn languages on or off this way one by one: the English page can be online while the French one is still off.

![The date fields and the switches per language under Sites in the sidebar of a page](screenshots/en/02-zijbalk-status.png)
<!-- screenshot: sidebar of the English page "Autumn walk 2026"; highlight Post Date, Expiry Date and the switches under Sites -->

## Publishing later: the post date
By default the **Post Date** is the moment you create the page. Pick a date and time in the future and save, and the page gets the status **Pending**. At that moment it goes live by itself, even when nobody is logged in. Handy for an announcement or campaign that has to start at a fixed moment.

## Offline by itself: the expiry date
With an **Expiry Date**, the page disappears by itself at that moment, even when the switch under **Sites** is still on. In the control panel it then shows as **Expired**. Want to show it again? Remove the expiry date or move it.

> **Note:** A page that's offline, because you disabled it or because of an expiry date, gives visitors an error page (404). The cards elsewhere on the site that point to that page disappear too. Search engines don't like pages that suddenly vanish. So don't just take a busy page offline; redirect it to another page if needed.

## The author
The **Author** field shows who made the page. That name doesn't appear on the site. It tells your colleagues who to ask. You can change it.

## When the site refuses to publish
When you publish, your site checks the order of the subheadings. If a heading skips a level, for example an H4 with no H3 above it, the site won't publish the page:

- you get the message **Couldn’t save entry.**;
- at the top it says **Found 1 error**, with the spot (for example row 1, column 1) and what to do, like "Make it an H3.";
- the row and the column with the problem turn red, with the same explanation below the column.

Fix the heading and save again. Read more in *Using subheadings: the heading structure*.

![At the top of the page the message Found 1 error: make the heading an H3](screenshots/en/03-kopniveaus-geblokkeerd.png)
<!-- screenshot: English page "Winter walking tips" after Save with Found 1 error at the top and the message Couldn’t save entry.; highlight the message -->

When the site spots a broken link, it warns you too, but then it does save the page (see *Finding broken links*).

> **Tip:** Filter the overview by status to quickly see which pages are scheduled, expired or disabled.

## Frequently asked questions
- **Is a disabled page deleted?** No, it's only invisible to visitors. You can always turn it back on.
- **Does a scheduled page really go live by itself?** Yes, at the time of the post date.
- **Is the author shown on the site?** No.

## See also
- Using subheadings: the heading structure
- Working with a draft
- Undoing things: revisions and the trash

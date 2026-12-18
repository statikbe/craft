# Putting a page under another page

The **Pages** section is a structure: pages can sit under other pages, like chapters and sections in a book. Here you read how to move a page, what that changes about the address and the breadcrumb, and what doesn't happen automatically.

## Why a structure?

A structure helps visitors and search engines understand how your content fits together. "Our team" belongs with "About us", "Children's walks" with "Walking routes". That keeps pages short and clear: a few short subpages beat one very long page.

## Method 1: the Parent field

1. Open the page you want to move.
2. In the sidebar on the right is **Parent**. Click the button to choose a page.
3. Select the page it should go under and click **Select**.
4. Click **Save**.

Want a page back at the top level? Remove the parent and save.

![The Parent field in the sidebar with the page Walking routes chosen](screenshots/en/01-ouder.png)
<!-- screenshot: sidebar of the English page "Children's walks" with Parent = Walking routes; highlight the field -->

## Method 2: dragging in the overview

1. Go to **Content** > **Pages**. The overview shows the pages as a structure, with subpages slightly indented.
2. Grab a page by the drag handle.
3. Drag it under the page you want. Drag a little to the right and it goes one level deeper; to the left and it goes back up.
4. Let go. The site saves your change right away.

Dragging also sets the order of pages on the same level.

![The Pages overview in structure view with a page being dragged](screenshots/en/02-slepen.png)
<!-- screenshot: Pages in the English control panel while dragging "Children's walks" under "Walking routes"; highlight the drag handle -->

## What changes

**The address.** The address follows the structure. "Children's walks" under "Walking routes" gets `…/walking-routes/childrens-walks`.

**The breadcrumb.** Above the title, the site shows the path: Home > Walking routes > Children's walks. That way visitors can easily click one level back.

**The old link.** The site automatically creates a redirect from the old address to the new one. After a move, it can take a moment before everything is updated. Check under **SEO** > **Redirects** that the redirect is there. If it isn't, open the page and save it one more time.

> **Note:** The subpages of a moved page get a new address too, because their parent's address changes along with it.

## What doesn't change

A subpage does **not** show up by itself in a dropdown menu or in the main menu. You manage the menus separately (see *Editing the menus*). Want visitors to find a subpage? Link to it from the parent page: with a link in the text, a button, or an overview column with cards.

## How deep can it go?

Technically as deep as you like. In practice, two or three levels are almost always enough. Think about the structure of your content before you create pages; moving them afterwards is possible, but gives them new addresses every time.

> **Tip:** Several short pages under a clear main page beat one long page that visitors have to search through.

## Frequently asked questions

- **Does "About us" then get a dropdown menu?** No, that doesn't happen automatically. Link to the subpages yourself, or have them added to the menu (see *Editing the menus*).
- **Can I put several subpages under one page?** Yes, as many as you like, and subpages under subpages too.
- **After moving, the address isn't right. What went wrong?** Check that you moved the right page. Then save the page one more time and check the redirect under SEO > Redirects.
- **Does the order in the overview matter?** It sets the order of the pages in the structure, not the order in your menus.

## See also

- Changing the slug
- Editing the menus
- Following up 404s and making redirects

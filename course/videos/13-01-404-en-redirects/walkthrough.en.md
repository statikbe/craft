# Following up 404s and making redirects

A **404** is an address on your site that doesn't exist: the visitor gets the page not found. That happens through old links on other sites, bookmarks, links in emails or brochures, or typos. A **redirect** automatically sends such an address on to a page that does exist. Here you read how to follow up the 404s and make redirects.

## The list of 404s

Click **SEO** in the sidebar and then **404's**. You see every address visitors tried that didn't exist:

- **URL**: the address;
- **Hits**: how often someone tried it;
- **Site**: in which language;
- **Last visit**: when it was last tried;
- **Redirect?**: a plus button to make a redirect right away.

With the dropdown at the top you show all 404s, only the addresses without a redirect (**Items without a redirect**) or only those with a redirect.

![The list of 404s in SEO](screenshots/en/01-404-lijst.png)
<!-- screenshot: SEO, 404's, demo addresses ("/en/walking-calendar-2024", "/wp-login.php") with hits; highlight the Redirect? column and the dropdown at the top -->

At launch we empty the list: during testing it fills up with test addresses. From then on you only see real visits.

## What do you follow up?

- **Many hits**: real people are looking for something here. For example a page of your previous site that another site still links to.
- **Strange addresses** like `/wp-login.php`, `/admin` or long strings of characters are bots looking for weak spots. Ignore them; there's nothing to do about them and they do no harm.
- **A typo** in an address you shared yourself: make a redirect for it.

> **Tip:** agree that one person checks the 404s regularly, for example monthly, and more often in the first weeks after launch.

## Making a redirect from the 404 list

1. Click the plus button in the **Redirect?** column.
2. The old address is already filled in under **Old pattern or URL to redirect**.
3. Under **URL to redirect to**, fill in the address of the page that best fits what the visitor was looking for. Fill in the path without the language in front: on the English site, `/calendar` takes you to `/en/calendar`. No exact replacement? Pick the overview or the parent page, and the homepage only if there's really no other option.
4. Leave **Method** on **301**: that's a permanent redirect. That way search engines also know the page has moved. (**302** is temporary.)
5. Save.
6. Test the old address on the site.

![The form of a new redirect](screenshots/en/02-nieuwe-redirect.png)
<!-- screenshot: New redirect, old URL filled in, URL to redirect to "/calendar", Method 301 -->

## Automatic redirects

When you change a page's slug, or move a page in the structure, the site makes a redirect from the old to the new address by itself (see *Changing the slug*). You see them in **SEO** → **Redirects**, with how often they're used (**Hits**).

## Making a redirect yourself

In **Redirects**, click **New redirect**. Typical cases:

- a **short address** for a campaign or a flyer: `/summer` to a page three levels deep;
- a **wrong link in an email you sent or a printed brochure**: you can't change the email anymore, but you can change the redirect;
- a page of your **previous site** that still gets many visits.

Only fill in the path (`/summer`), not the full domain. Under **Enable for site**, pick which language the redirect applies to, or **All Sites**.

## Don't delete redirects

> **Note:** don't delete redirects after launch, even when they look old. Bookmarks, old emails and search engines sometimes keep using them for years. A redirect costs nothing.

## Broken links in your own content

The 404 list shows what visitors try in vain. For broken links **in your own pages** there's the **Broken links** widget on the dashboard, and the links panel in the sidebar of every page (see *Finding broken links*). That way you fix the problem at the source.

## Frequently asked questions

- **Do I need to redirect every 404?** No, only those from real visitors. Ignore the bots.
- **What if the old page has no successor?** Redirect to the page that comes closest, or leave the 404: a good page not found (see *The fixed pages*) also helps the visitor along.
- **I changed a slug. Do I need to make a redirect myself?** No, the site does that. You can check it under **SEO** > **Redirects** if you like.

## See also

- Changing the slug
- Finding broken links
- The fixed pages

# Changing the slug

The slug is the last bit of your page's address, for example `childrens-walks` in `…/en/walking-routes/childrens-walks`. Here you read how it's made, why it doesn't change along with the title, how to change it and what happens to the old address.

## How the slug is made

The **first time you save**, the site makes the slug from the title:

- spaces become dashes;
- capitals become lowercase;
- punctuation and special characters disappear or are replaced.

So "Walking with children!" becomes `walking-with-children`. You find the slug in the sidebar on the right of the edit screen, in the **Slug** field.

![The Slug field in the sidebar of the edit screen](screenshots/en/01-slug-veld.png)
<!-- screenshot: sidebar of the English page with the Slug field "walking-with-children"; highlight the field -->

## Changing the title doesn't change the slug

If you change the title later, the slug stays the way it was. That's on purpose: links in emails, flyers, bookmarks and search engines keep working that way. It does mean you need to change the slug yourself when the title really says something different.

## Changing the slug

There are two ways:

1. **Type it yourself**: click in **Slug** and type a new one. You don't need to type dashes or lowercase letters: the site sorts that out itself.
2. **Again from the title**: empty the field and save. The site makes a new slug from the current title.

Then save the page.

> **Tip:** Keep the slug short, with the word people search for. A title of seventeen words can have a slug of two words, like `childrens-walks`.

## Check it

The site turns every character into a valid version, so you can't type anything wrong. Still, it's worth checking the slug, especially if you use the address in a flyer, on a poster or in an email. Is there a typo in it, or did something drop out of a name with accents?

## What happens to the old address

If you change the slug of a page that's **already live**, the site automatically creates a redirect from the old address to the new one. Anyone who uses the old link still lands on the right page.

You find those redirects under **SEO** > **Redirects**. Search for the old slug to check that it's there.

![An automatically created redirect in SEO, Redirects](screenshots/en/02-redirect.png)
<!-- screenshot: SEO > Redirects, filtered on "walking-with-children"; highlight the row -->

> **Note:** Don't delete redirects on a live site without a good reason. People may still have the old address as a bookmark, and search engines still know it. Read more about redirects in *Following up 404s and making redirects*.

Preferably change the slug **before** a page goes live. Then there are no old addresses going around yet.

## After a copy

If you copy a page, the copy gets the slug of the original with a number at the end, like `walking-routes-2`. That's not tidy and says nothing. Change both the title and the slug before you publish the copy.

## Frequently asked questions

- **Why doesn't the address change when I change the title?** So existing links keep working. Change the slug yourself, or empty the field and save.
- **Are there characters I can't use?** You can type what you like: the site turns it into a valid version. Do check the result.
- **Does the slug matter for search engines?** A short, clear slug helps visitors and search engines understand what the page is about. But the content of your page counts for much more.
- **Is that redirect always created automatically?** Yes, when you change the slug of an existing page. If you move a page in the structure, check that it's there (see *Putting a page under another page*).

## See also

- Putting a page under another page
- Following up 404s and making redirects

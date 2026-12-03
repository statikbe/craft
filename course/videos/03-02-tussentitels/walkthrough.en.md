# Using subheadings: the heading structure

Headings give your page a structure, like the chapters and sections of a book. Here you read which headings the site makes itself, which ones you pick in your text, and how the site checks that your structure adds up.

## Why headings matter

- **Accessibility**: someone using a screen reader often has a list of all the headings read out, and jumps straight to the right part. If the structure doesn't add up, that reader gets lost.
- **Search engines** read your page the same way: headings tell them what the page is about and how it's built up.
- **Readability**: people who scan the page quickly also find the right part straight away.

So pick a heading for the **structure**, not for how big the letters are.

## The levels on a page

| Heading | What | Who makes it |
|---|---|---|
| **H1** | The title of the page (on the home page: the title in the Hero). There's only one | The site, from the **Title** field |
| **H2** | The title of a column, for example of a text column or an FAQ | The site, from the column's title |
| **H3** | The titles of the cards in an overview, team or Card column | The site |
| **H3–H5** | Subheadings in your text | You, through **Heading** |

In the text you mostly use **Heading 3**, sometimes **Heading 4** as a part of a Heading 3. You'll rarely need **Heading 5**.

## Making a subheading

1. Open the text column and put the cursor in the line that should become a subheading.
2. Click the **Heading** menu in the toolbar.
3. Pick **Heading 3** (or **Paragraph** to turn it back into normal text).

To the left of every heading, a label shows its level: H3, H4, H5. So you see straight away what you picked.

![A text column with the subheading What to bring? and the label H3 in front of it](screenshots/en/01-kop-label.png)
<!-- screenshot: text column panel on the English page "Children's walks", heading "What to bring?" with label H3; highlight the label and the Heading menu -->

## The heading outline

On the right, in a page's sidebar, you find the **Heading outline** panel. It shows all the headings of the page in order, indented per level, from the page title to the headings in your texts. A heading that's only for screen readers is listed as hidden. A heading that skips a level gets a mark. The panel updates shortly after you type.

![The Heading outline panel in the sidebar](screenshots/en/02-structuur.png)
<!-- screenshot: sidebar with Heading outline: page title, "Before you set off", "What to bring?" indented -->

## Don't skip a level

A heading may go at most one level deeper than the heading above it. An H4 straight under an H2 skips the H3, and that doesn't add up.

If you save a page where a heading skips a level, **the site doesn't publish it**:

- you get the message **Couldn’t save entry.**;
- at the top it says **Found 1 error**, with the location (for example row 1, column 1) and what to do, such as "Make it an H3.";
- the row and the card of the column with the problem turn red, and the same explanation appears below the column;
- in **Heading outline** the heading is red, with the number of issues next to the title.

Change the heading and save again. If you're working in a draft, the check only happens when you apply the draft.

![A row and column in red with the message about the heading levels](screenshots/en/03-fout.png)
<!-- screenshot: after Save with an H4 under an H2: message at the top, red row and red column card; highlight all three -->

## A heading in the text needs a column title

If you use Heading 3 in a text column without a title, that H3 isn't under an H2 and you get the message "Give this column a title". Two ways to fix it:

- fill in the column's title;
- if a visible title doesn't fit your design, switch off **Show title**. The title stays an H2, but only screen readers read it out. It should still describe the content below it.

## The overview for the whole site

On your dashboard you find the **Heading issues** widget. Not there? Add it with **New widget**. It shows the pages of the site with issues in their headings, with a link to edit each page. Handy after an import, or when you're checking older content.

> **Tip:** If you often need Heading 4 or lower, there's probably too much on one page. Spread the content over several pages and link to them. There the structure starts again at H1.

## Frequently asked questions

- **Can I use a heading to make text bigger?** No, pick a heading for the structure. Want something to stand out? Think about a quote or numbers.
- **How deep can I go?** H3 is your normal subheading, H4 can be a part of it. H5 hardly ever.
- **Why can't I save my page?** Probably a heading skips a level or a column is missing a title. Read the message at the top (**Found 1 error**) and look for the red row.
- **Can bold text be a subheading?** No. For screen readers and search engines, bold text is normal text.

## See also

- Formatting text
- Linking to a block with anchors
- Rows and columns: the idea

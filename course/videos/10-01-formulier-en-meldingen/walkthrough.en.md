# Editing a form and choosing who gets an email

You make and manage forms in **Formie**. Here you read how to add a field to an existing form, how to choose who gets an email, and what you're better off leaving alone.

## Opening a form

Click **Formie** in the sidebar. You see the **Forms** list. Click a form to open it. At the top are the tabs, including **Fields**, **Behaviour**, **Email Notifications**, **Usage** and **Settings**.

## Adding a field

1. Go to the **Fields** tab.
2. Drag a field type from the list to the spot in the form where you want it. Drag it next to an existing field and they'll sit side by side.
3. The **Edit Field** window opens right away. Set up the field:
   - **Label** (tab **General**): the question. Every field needs a label, for screen readers too.
   - **Required Field** (tab **Validation**): does someone have to fill this in?
   - **Required Error Message** (tab **Validation**, appears when the field is required): what people see when a required field is empty. Say what's missing: "Please fill in your organization".
   - **Instructions**: a short explanation below the label, when the question doesn't speak for itself.
4. Click **Apply** to close the window, and then **Save** at the top to save the form.

![The Edit Field window, tab Validation: Required Field is on and the error message "Please fill in your organization" is filled in](screenshots/en/01-veld-instellen.png)
<!-- screenshot: Formie, contact form "Contact_EN", Edit Field window of the new field "Organization", tab Validation: Required Field on, Required Error Message filled in (not saved) -->

In the **Conditions** tab you show a field only when someone gave a certain answer, for example "How many children are coming along?" only when someone answers "Yes" to "Are you coming with children?".

## Saving means live right away

> **Note:** a form has no draft. **Save** puts the change on the site right away. And if you remove a field and save, all the answers people gave in that field are gone too.

After every change, test by filling in the form yourself on the site.

## What happens after sending

In the **Behaviour** tab, under **Completion Behaviour**, you choose what people see: a message on the same page, or a redirect to a thank-you page you make yourself.

## Who gets an email? The notifications

The **Email Notifications** tab holds the emails that go out with every submission. Forms made from our stencil have two:

- **Admin Notification**: to you, with all the answers.
- **User Notification**: a confirmation to the email address the person filled in.

Open a notification to change it:

- **Recipient Emails**: the recipients. Separate several addresses with a comma. The **Advanced** tab also has fields for **CC** and **BCC**.
- **Subject** and **Email Content**: yours to change. With the plus button you insert answers from the form; they appear as colored labels, and in the email they're replaced by what the person typed.
- Tab **Preview**: what the email looks like, with made-up example data.

![An admin notification with recipients, subject and content](screenshots/en/02-melding.png)
<!-- screenshot: tab Email Notifications, Admin Notification EN open; Recipient Emails, Subject and the plus button in Email Content in view -->

### Sender and reply address

- **From Email** and **From Name** (tab **Advanced**): leave them as they are. The sender address belongs to a sending domain that's approved for your site. Change it and the emails end up in spam or don't arrive at all. Want to send emails from your own domain? Ask us: that takes a technical setting.
- **Reply-To Email**: you can change this. Whoever replies to the email writes to this address. In the admin notification it's often set to the email address of the person who filled in the form, so you can reply right away. In the confirmation to that person, you'd put your general address, for example. There can only be one reply address.

## A new form

Click **New Form**, give it a name and, under **Stencil**, pick the contact form in your language (for example "Contact Form EN"), or duplicate an existing form (**Duplicate** in the action menu). Then the notifications and spam protection are already right. After that, place it on a page with a form column; the **Usage** tab shows where a form is used.

> **Tip:** let us check your first form of your own before it goes live.

## Frequently asked questions

- **Can the reply address be different per form?** Yes, you set it per notification, so per form.
- **So who does the email actually go to?** Check **Recipient Emails** in the admin notification. On a new site it sometimes still has our address: send us the right addresses before launch, or change them yourself.
- **Can I remove a field without losing the old answers?** Export the submissions first (see *Viewing and exporting submissions, and spam*), or keep the field and make it optional.

## See also

- Viewing and exporting submissions, and spam

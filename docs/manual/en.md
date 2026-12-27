---
title: "Hermaily: the manual"
plugin_version: 1.0.2
language: en
translation: es.md
---

# Hermaily: the manual

WordPress sends a lot of email: password resets, new user notifications, WooCommerce orders, contact form messages, comment notifications. By default it hands all of it to PHP's `mail()`, which on most hosts means the message leaves from a shared server with no reputation, and a good part of it ends up in spam or never arrives. The usual cure is an SMTP plugin, but many hosts block the SMTP ports (587 and 465).

This plugin takes a different road. It catches every message that goes through `wp_mail()` and sends it with the [Hermaily](https://hermaily.com) API, over HTTPS. Port 443, the one every web page uses, is never blocked, so it works on any host. Hermaily is an email service hosted in the European Union.

There isn't much to configure: paste an API key and you're done. The rest of this manual explains what each setting is for, what the warnings on the settings page mean, how to read the log, and what to do when something doesn't arrive.

I wrote this manual for version 1.0.2. The screenshots come from a demo site, Northwind Bakery, a small bakery that takes orders online. Its email domain is example.com, and none of the addresses in them are real.

## Contents

1. [Installation](#installation)
2. [Before you start: a Hermaily account and an API key](#before-you-start-a-hermaily-account-and-an-api-key)
3. [The settings page](#the-settings-page)
4. [The settings, one by one](#the-settings-one-by-one)
5. [Keeping the key in wp-config.php](#keeping-the-key-in-wp-configphp)
6. [Warnings on the settings page](#warnings-on-the-settings-page)
7. [Sending a test email](#sending-a-test-email)
8. [What goes through Hermaily](#what-goes-through-hermaily)
9. [When a message can't be sent](#when-a-message-cant-be-sent)
10. [The log](#the-log)
11. [One message in detail](#one-message-in-detail)
12. [The More plugins tab](#the-more-plugins-tab)
13. [Multisite](#multisite)
14. [Deactivating and deleting the plugin](#deactivating-and-deleting-the-plugin)
15. [Privacy: what is sent and what is stored](#privacy-what-is-sent-and-what-is-stored)
16. [Troubleshooting and FAQ](#troubleshooting-and-faq)
17. [For developers](#for-developers)

## Installation

You need WordPress 6.2 or later and PHP 7.4 or later. Nothing else: no SMTP port, no PHP extension beyond what WordPress already uses.

- **From WordPress.org**: in your WordPress admin, go to **Plugins → Add New**, search for "Hermaily" and click **Install Now**, then **Activate**.
- **From GitHub**: download [hermaily.zip](https://github.com/davefx/hermaily-for-wordpress/releases/latest/download/hermaily.zip), which is always the latest version, and upload it in **Plugins → Add New → Upload Plugin**.

Once it's active, the plugin's row in **Plugins** has a **Settings** link that takes you straight to its page.

![The plugin's row in the Plugins list, with its Settings link](images/en/plugins-row.png)

Activating the plugin changes nothing by itself: until you save an API key, WordPress keeps sending email the way it always did.

## Before you start: a Hermaily account and an API key

The plugin sends through your own Hermaily account, with the limits of your plan, so you need one. The steps on Hermaily's side are:

1. **Create an account** at [hermaily.com](https://hermaily.com). New accounts may need to be approved before they can send; the plugin tells you if yours is still pending (see [Warnings on the settings page](#warnings-on-the-settings-page)).
2. **Add and verify your domain**, the one your site's email will come from (`example.com` in the demo). Hermaily gives you a few DNS records to add at your domain provider; once they're in place, the domain shows as verified. Until then, Hermaily won't send from it.
3. **Create an API key** in the [API keys page of your Hermaily dashboard](https://app.hermaily.com/api-keys). Keys start with `hm_`. Choose a **transactional** key: broadcast keys are meant for newsletters and won't work for the email WordPress sends.

Two things about keys that explain most of the warnings you may see later:

- **Each key belongs to one domain.** Every message sent with it must come from an address on that domain or one of its subdomains (`orders@example.com` or `no-reply@shop.example.com`, but not `someone@gmail.com`).
- **The key is a password.** Anyone who has it can send email in your name. Don't paste it in support forums or screenshots.

## The settings page

Everything lives in **Settings → Hermaily**. The page has three tabs: **Settings**, **Log** and **More plugins**.

On a fresh install the Settings tab tells you what to do: create a key and paste it in the first field.

![The settings page before saving an API key](images/en/settings-no-key.png)

Paste the key, click **Save Changes**, and from that moment every email WordPress sends goes through Hermaily. If you left the default sender empty, the plugin asks Hermaily which domain the key belongs to and proposes a sender on it (`wordpress@` followed by the domain); you can change it afterwards.

This is the same page once it's set up. Under the key, the plugin shows the domain the key sends from and whether it is verified:

![The settings page with the key saved, a verified domain and the default sender](images/en/settings.png)

## The settings, one by one

| Setting | What it does | Default |
|---|---|---|
| API key | Your Hermaily key. With no key, the plugin does nothing and WordPress sends email by itself. | Empty |
| Default sender email | The address used when a message doesn't say who it's from. | Empty (proposed when you save a key) |
| Default sender name | The name shown next to that address. | Empty |
| Force sender | Sends every message from the default sender, whatever address the message asked for. | Off |
| Keep the log for | How many days the log keeps each message, from 0 to 365. 0 turns the log off. | 30 days |

### API key

The field is a password field, and the saved key is never printed back into the page: once saved, the field stays empty and says "Saved. Paste a new key to replace it." To replace the key, paste the new one and save. Leaving the field empty and saving keeps the old key.

To stop using Hermaily without deactivating the plugin, tick **Remove the saved key** and save. WordPress goes back to sending email by itself.

### Default sender email and name

WordPress and its plugins don't always say who a message is from. When they don't, WordPress itself would use `wordpress@` followed by your site's domain, and the name "WordPress". The default sender replaces both.

The address must be on the key's domain, or Hermaily will refuse the messages. The page warns you if it isn't (see [Warnings on the settings page](#warnings-on-the-settings-page)). If you leave the name empty, messages go out as "WordPress", so it's worth filling it in with your site's name.

Messages that do say who they're from (a WooCommerce order email, say) keep their own sender, unless **Force sender** is on. The core filters `wp_mail_from` and `wp_mail_from_name` still apply, exactly as they do without the plugin.

### Force sender

Some plugins send email "from" an address that isn't yours. The classic case is a contact form that sends you the visitor's message as if the visitor had written it: from `visitor@example.net`. Hermaily won't send that, because the address isn't on your domain.

With **Force sender** on, every message goes out from the default sender. The address the message asked for isn't lost: it becomes the **Reply-To**, so when you click Reply, your answer still goes to the visitor. If the message already had its own Reply-To, that one is kept.

It only changes messages whose sender differs from the default one, and only if you've filled in a default sender email.

### Keep the log for

The [log](#the-log) keeps one row per message: date, recipients, subject and status, never the content. Rows older than this many days are deleted once a day. Set it to 0 to turn the log off: nothing is recorded, and what was already there is deleted at the next daily clean-up.

## Keeping the key in wp-config.php

If you'd rather not keep the key in the database (because you deploy the same database to several environments, or because you manage secrets outside WordPress), define it in `wp-config.php`, above the line that says "That's all, stop editing!":

```php
define( 'HERMAILY_API_KEY', 'hm_your_key_here' );
```

The constant wins over any key saved in the settings. The field on the page is then locked and says where the key comes from:

![The API key field when the key is defined in wp-config.php](images/en/settings-constant.png)

To go back to the field, remove the line from `wp-config.php`.

## Warnings on the settings page

Each time you open the settings page (at most once a day; after an error, again ten minutes later), the plugin asks Hermaily which domain the key belongs to and whether it can send. If something will stop your email from going out, the page says so at the top. These are the warnings you may see, and what to do about each one.

| Warning | What it means | What to do |
|---|---|---|
| The domain is not verified yet | Hermaily doesn't send from a domain until its DNS records are in place. | Add the records Hermaily gave you at your domain provider and wait for them to be checked. |
| The account is pending approval | New accounts are reviewed before they can send. | Wait. You can leave everything set up in the meantime. |
| The account is paused, suspended or closed | Hermaily has stopped sending for this account. | Check your Hermaily dashboard or contact Hermaily support. |
| The key can only send through the broadcast stream | It's a newsletter key. | Create a transactional key and paste it instead. |
| The default sender is not on the key's domain | Hermaily will refuse every message from that address. | Change the default sender, or turn on Force sender. |
| Hermaily does not accept this API key | The key is wrong, incomplete or was revoked. | Copy it again from the dashboard, or create a new one. |

A domain that isn't verified yet looks like this. The line under the key also says "not verified yet":

![The warning for a domain that isn't verified yet](images/en/warning-unverified.png)

An account that Hermaily hasn't approved yet:

![The warning for an account pending approval](images/en/warning-pending.png)

A broadcast key, which can't send WordPress's email:

![The warning for a key that can only send newsletters](images/en/warning-broadcast.png)

A default sender outside the key's domain (here, `example.net` with a key for `example.com`):

![The warning for a default sender outside the key's domain](images/en/warning-sender.png)

And a key Hermaily doesn't accept:

![The error for an API key that Hermaily doesn't accept](images/en/error-key.png)

If Hermaily can't be reached at all, the page shows the error it got instead, and tries again ten minutes later. None of these checks stop you from saving the settings.

## Sending a test email

Below the settings there's **Send a test email**. It's filled in with your own address; change it if you like, and click **Send test email**. The button is disabled until there's a key.

If Hermaily accepts the message, the page shows the id Hermaily gave it. Accepted means Hermaily has it and will deliver it; whether it actually arrived is something you'll see in the [log](#the-log) a few seconds later.

![Hermaily accepted the test email](images/en/test-sent.png)

If Hermaily refuses it, the page shows Hermaily's own explanation. Here, the sender wasn't on the key's domain and Force sender was off:

![Hermaily refused the test email, with its explanation](images/en/test-failed.png)

There's a third answer you may get: "The test email was sent, but not through Hermaily: another plugin is handling wp_mail()". It means another plugin (usually an SMTP or email delivery plugin) caught the message before this one. Deactivate the other plugin: two plugins delivering the same email is never a good idea.

## What goes through Hermaily

Everything that WordPress, its theme and its plugins send with `wp_mail()`, which is nearly everything: WordPress's own messages, WooCommerce, contact forms, membership plugins, backup notifications... The plugin reads each message the same way `wp_mail()` does, so these all work as you'd expect:

- recipients in To, CC and BCC, and the Reply-To;
- plain text and HTML messages (the `Content-Type` header and the `wp_mail_content_type` filter);
- attachments, with their file names;
- extra headers that plugins add;
- the core hooks `wp_mail_from`, `wp_mail_from_name`, `wp_mail_content_type`, `wp_mail_succeeded` and `wp_mail_failed`.

A few things are different:

- **At most 50 recipients per message**, counting To, CC and BCC together. A message with more is not sent, and the log says why.
- **Messages already built as multipart MIME** (a `Content-Type` header with its own `boundary`) are left to WordPress, which sends them the usual way. Very few plugins do this.
- **Email sent without `wp_mail()`**, by a plugin that talks to its own mail server directly, doesn't go through Hermaily. That's rare too.

## When a message can't be sent

If Hermaily refuses a message, or can't be reached, the message is **not** sent: the plugin doesn't fall back to PHP's `mail()` or to any other way of sending. Instead, it tells everyone who may be listening:

- `wp_mail()` returns `false`, as it does when sending fails without the plugin, so the plugin that sent the message can tell;
- the `wp_mail_failed` action is fired with Hermaily's explanation, so logging plugins record it;
- the log gets a row with the status **Not sent** and the reason.

Only when there's no key at all does WordPress send by itself.

## The log

The **Log** tab lists the messages of the last days, newest first, 20 per page:

![The log: date, recipients, subject and status of each message](images/en/log.png)

| Column | What it shows |
|---|---|
| Date | When the message was sent, in your site's time zone. Click it to open the message. |
| To | Every recipient: To, CC and BCC. |
| Subject | The message's subject. |
| Status | What Hermaily last said about the message, and the error if it wasn't sent. |

Statuses are not live: each one is what Hermaily said the last time the plugin asked. **Refresh statuses** asks again for the messages on the page whose status can still change (a delivered message can still be marked as spam, for instance; a bounced one can't change any more). Opening a message also asks for its current status.

These are the statuses you may find:

| Status | What it means |
|---|---|
| Queued | Hermaily accepted the message and is about to send it. |
| Sending | Hermaily is handing it to the recipient's server. |
| Sent | The recipient's server took it; delivery not yet confirmed. |
| Deferred, retrying | The recipient's server asked to try later (a full mailbox, a busy server). Hermaily keeps trying. |
| Delivered | The recipient's server confirmed it. |
| Held for review | Hermaily is holding it for review before sending. |
| Suppressed | Not sent, because the address is on your suppression list (it bounced before, or complained). |
| Rejected | Hermaily refused to send it. |
| Failed | Hermaily couldn't deliver it after trying. |
| Bounced | The recipient's server refused it, usually because the address doesn't exist. |
| Marked as spam | It was delivered, and the recipient reported it as spam. |
| Not sent | It never reached Hermaily: the plugin shows the reason under the status. |

In the demo log there's a bit of everything: the test email just sent, still queued; delivered order emails, an order confirmation that bounced, a newsletter-style message a customer reported as spam, a contact form message that wasn't sent (before Force sender was turned on), and an email still waiting for a full mailbox.

## One message in detail

Click a message's date to open it. The plugin asks Hermaily for its current status and shows every event Hermaily recorded: when it was sent, when it was delivered, and, if your Hermaily account tracks them, when it was opened or a link was clicked.

![A password reset email: sent, delivered, opened and clicked](images/en/log-message.png)

When something goes wrong, the events say what. This order confirmation bounced: the recipient's server answered that the address doesn't exist.

![An order confirmation that bounced, with the recipient server's answer](images/en/log-bounced.png)

| Event | What happened |
|---|---|
| Sent | Hermaily handed the message to the recipient's server. |
| Delivered | The recipient's server accepted it. |
| Delayed | The recipient's server asked to try later. |
| Bounce | The recipient's server refused it. |
| Complaint | The recipient reported it as spam. |
| Rejected | Hermaily refused to send it. |
| Opened | The recipient opened it (only if open tracking is on in Hermaily). |
| Clicked | The recipient clicked a link (only if click tracking is on in Hermaily). |
| Rendering failure | Hermaily couldn't build the message. |
| Unsubscribed | The recipient unsubscribed. |

The **Details** column shows the extra data Hermaily recorded for the event, such as the server's answer for a delivery or a bounce. A message with the status Not sent never reached Hermaily, so it has no Hermaily id and no events: its row shows the error instead.

## The More plugins tab

The third tab lists my other WordPress plugins, in case one of them is useful to you. The list comes with the plugin: nothing is downloaded to show it. Only the plugins' icons are loaded by your browser from WordPress.org, as WordPress's own plugin installer does.

![The More plugins tab](images/en/more-plugins.png)

## Multisite

On a multisite network each site has its own settings and its own log, so each site can use its own key and domain. A key defined in `wp-config.php` with `HERMAILY_API_KEY` applies to every site of the network at once.

## Deactivating and deleting the plugin

- **Deactivating** stops sending through Hermaily straight away: WordPress goes back to sending email by itself. Settings and log are kept, in case you activate it again.
- **Deleting** the plugin from **Plugins** also deletes its settings and its log, on every site of the network. Your Hermaily account and its own message history are not affected.

## Privacy: what is sent and what is stored

**Sent to Hermaily**, and only once you've entered a key:

- every email WordPress sends: sender, recipients, subject, content, extra headers and attachments;
- when an administrator opens the settings page (at most once a day), the key, to ask which domain it belongs to;
- when an administrator opens a message in the log or refreshes the log, the key and those messages' Hermaily ids, to ask for their status.

**Stored by the plugin**, in your WordPress database: its settings, and the log (date, recipients, subject, Hermaily's id, status and the error, if any). The content of the messages is never stored. Hermaily keeps messages for your plan's history period; see its [privacy policy](https://hermaily.com/en/privacy/) and [terms](https://app.hermaily.com/legal/terms).

The More plugins tab doesn't send anything; the browser loads the icons from WordPress.org.

## Troubleshooting and FAQ

**The test email says it was accepted, but it didn't arrive.**
Open the log and look at its status. Delivered means the recipient's server has it: check the spam folder. Deferred means the recipient's server asked to wait. Bounced shows the server's reason in the message's events.

**Hermaily refuses my messages with "forbidden".**
The sender isn't on the key's domain. Set a default sender on that domain, and turn on Force sender if some plugin sends from other addresses.

**My contact form messages are refused.**
The form sends "from" the visitor's address. Turn on Force sender: the messages will come from your default sender, and replying will still reach the visitor.

**Do I need to keep my old SMTP plugin?**
No, and it's better not to. Deactivate it: with two plugins handling `wp_mail()`, only one of them sends, and it may not be the one you expect.

**What happens if I remove the key?**
WordPress goes back to sending email by itself, as it did before you installed the plugin.

**What happens if Hermaily is down?**
Messages sent while it can't be reached are not sent, and the log records each one as Not sent, with the reason. They aren't retried later. Messages that Hermaily has already accepted are its responsibility, and it retries them itself.

**The log is empty.**
Either nothing has been sent yet, or **Keep the log for** is 0 (the Log tab says so).

**The domain line says "not verified yet", but I've added the DNS records.**
DNS changes take a while to spread, and Hermaily checks them periodically. Once Hermaily sees the domain as verified, the warning goes away the next time the plugin asks, which it does at most once a day. Messages are not held back by that line: what counts is what Hermaily says when it receives each one.

**Does it work with WooCommerce?**
Yes. WooCommerce sends its emails with `wp_mail()`, so every order email goes through Hermaily, with its attachments.

**Is the content of my emails stored?**
Not by this plugin. See [Privacy](#privacy-what-is-sent-and-what-is-stored).

**Something else?**
Ask in the [support forum](https://wordpress.org/support/plugin/hermaily/). I answer there myself.

## For developers

**Adding a tag or metadata.** The `hermaily_payload` filter receives the request body just before it's sent to Hermaily, and the original `wp_mail()` arguments. Use it to add a `tag` or `metadata`, which group messages in Hermaily's statistics and webhooks:

```php
add_filter( 'hermaily_payload', function ( $payload, $atts ) {
	$payload['tag'] = 'shop';
	return $payload;
}, 10, 2 );
```

**Hooks the plugin respects.** It hooks `pre_wp_mail`, so it runs inside `wp_mail()`: if an earlier `pre_wp_mail` filter already decided the result, the plugin leaves it alone. It applies `wp_mail_from`, `wp_mail_from_name` and `wp_mail_content_type` as `wp_mail()` does, and fires `wp_mail_succeeded` and `wp_mail_failed` with the same data. The `phpmailer_init` action doesn't run for messages sent through Hermaily, because PHPMailer isn't used.

**Where things are stored**, in case you need them:

| Name | Type | What it holds |
|---|---|---|
| `hermaily_settings` | Option | The settings: `api_key`, `from_email`, `from_name`, `force_from`, `log_days`. |
| `hermaily_domain` | Option | What Hermaily last said about the key's domain, and until when. |
| `hermaily_db_version` | Option | The version of the log table. |
| `{prefix}hermaily_log` | Table | The log. |
| `hermaily_purge_log` | Cron event | The daily clean-up of the log. |
| `HERMAILY_API_KEY` | Constant | The key, when defined in `wp-config.php`. |

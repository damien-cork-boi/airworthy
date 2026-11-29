---
title: Site Health says PHP 7.4. Is it still being patched?
slug: is-your-php-still-patched-wordpress
description: WordPress Site Health shows your PHP version number, but not whether your host is still fixing security holes in it. Here is how to find out, and what to do if the answer is no.
date: 2026-11-30
draft: false
---

Your PHP version is not the whole story. Two sites can both say "PHP 8.1", and one can have every recent security fix while the other has none. WordPress can't tell you which you have. Here is how to find out, and what to do about it.

## Why the version number isn't enough

The PHP project no longer releases fixes for PHP 8.1 and older. Many of those older versions are still running, and a lot of them are still being patched, just not by the PHP project. Linux distributions and hosting control panels (CloudLinux, cPanel, Plesk, Debian, Ubuntu, Red Hat) copy security fixes back into the old version and ship them as an update that **keeps the same version number**. That is called a backport.

So "PHP 7.4" on its own can mean two very different things:

- **Backported:** a host that applies the vendor's updates, and has the latest fixes.
- **Abandoned:** a server nobody has updated for years, and no fixes at all.

Both show the same line in **Tools > Site Health > Info > Server**. That screen reports the version number, and the number doesn't change when a fix is backported.

## Why it matters right now

On 21 October 2026, PHP [released fixes for two critical security vulnerabilities](https://www.php.net/archive/2026.php#2026-10-21-5), in new releases of PHP 8.2 to 8.5: 8.2.35, 8.3.36, 8.4.27 and 8.5.12. For PHP 8.1 and older the PHP project released nothing, so the only fixes are the backports that hosts and distributions made themselves. PHP 8.2 joins that group when it ends on 31 December. There is more on that in [PHP 8.2 end of life: what to do](/articles/php-8-2-end-of-life-wordpress/).

## How to tell: the build date

Every PHP build records the date it was made. You can find it in two places:

- In `phpinfo()`, on the line **Build Date**. Your host or a developer can show you this page.
- On the command line, `php -v` prints it after the version, in brackets: `(built: …)`.

Compare that date with the date of the fixes you care about:

| What you see | What it means |
| --- | --- |
| Built **after** the fixes came out | Very likely includes them. |
| Built **before** the fixes, from a vendor that backports (CloudLinux, cPanel, Plesk, Debian, Ubuntu, Red Hat) | The update exists but hasn't been applied to this server yet. Ask your host to apply the latest PHP updates. |
| Built **before** the fixes, and no vendor you recognise | Very likely without them. |

This is strong evidence, not proof. A build date can't tell you that a particular fix was backported, only that the server's PHP was made after it could have been. If it matters, ask your host in writing.

## What to ask your host

Not "is my site secure?" That has no answer. Ask:

> Are you still applying security fixes to the PHP version my site runs, and until what date?

A good host answers in a sentence. If the answer is vague, or "until you upgrade", plan to upgrade.

## Backports are only half the job

Even a fully patched old PHP only gets **security** fixes. It doesn't stop your plugins from falling behind, and it doesn't help when a plugin you need drops support for your PHP version. A backport buys you time to plan. It is not a reason to stay.

## What to do

1. **Check what you run:** Tools > Site Health > Info > Server shows the version. Then check the build date as above.
2. **Ask your host** the question above, and what they plan to do when your version ends.
3. **Check your plugins before you move.** [Airworthy](https://wordpress.org/plugins/airworthy/) is free and reads every plugin and theme without running them, so you can see which ones would break on the PHP version you are heading to. It also reads your server's build date and vendor, and adds a **PHP security fixes** check to Site Health, so you don't have to look it up yourself.
4. **Move to a supported version** with a backup, and a staging copy if your host has one. The steps are in [PHP 8.2 end of life: what to do](/articles/php-8-2-end-of-life-wordpress/).

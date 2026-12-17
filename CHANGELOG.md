# Changelog

## TBA

* Fixed messages being fetched again after their conversations were deleted for good (trash emptied) while the "Deletion delay" still kept them on the server
* Fixed the "Deletion delay" being postponed on every fetch for as long as the message was still on the server, so messages were never deleted from it
* Fixed messages being identified by their position on the server, which on POP3 changes when other messages are deleted, so a delayed deletion could remove a different message: they are now identified by their Message-ID, and a delayed deletion recorded without one is dropped instead of deleting by position

## 3.0.1 - 2026-09-22

* Fixed the module icon showing as a broken image in Manage > Modules until the module is activated

## 3.0 - 2026-07-15

* There's now a "Deletion delay" option next to "Delete messages after fetch" in each Mailbox > Connection Settings > Fetching Emails, so messages can be kept on the server for a while (1 hour, 12 hours, 1 day, 2 days, 1 week or 1 month) after being fetched before being permanently deleted. Defaults to "Immediately" to preserve previous behavior
* Implement module update mechanism

## 2.0.2 - 2026-07-15

* Test version to test update mechanism

## 2.0 - 2023-07-05

* There's now an option to activate "Delete messages after fetch" in each Mailbox > Connection Settings > Fetching Emails
* Introduce this CHANGELOG.md file

## 1.0 - 2023-06-03

* First version
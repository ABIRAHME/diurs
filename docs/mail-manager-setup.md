# Mail management on Namecheap

1. Upload the updated DIURS application files. Keep the site's existing production `.env`. PHP 8.2 or later needs PDO MySQL, DOM, mbstring, and OpenSSL. The worker uses the site's bundled PHPMailer in `storage/vendor` and the existing `MAIL_*` SMTP settings. Set `MAIL_QUEUE_REPLY_TO` to a monitored address if your SMTP sender is a no-reply mailbox.
2. In cPanel phpMyAdmin, select the existing production DIURS database and import `sql/mail_manager.sql`. The migration adds four tables and leaves the existing tables intact.
3. In cPanel **Cron Jobs**, choose **Once Per Five Minutes** and enter a command like:

   ```sh
   /absolute/path/to/php /home/CPANEL_USER/public_html/bin/process-mail-queue.php >> /home/CPANEL_USER/diurs-mail-cron.log 2>&1
   ```

   Replace both example paths with your account's PHP CLI and DIURS paths. Keep the log outside the web root. The cron script accepts CLI calls only. It can also be run from cPanel Terminal with the same PHP command. A manual run processes real queued messages, so check the queue first.

4. Open **Admin → Mail management → History**. After a cron run, it shows the last worker check. Queue one reply to a contact message from an address you control to verify SMTP acceptance and check the receiving mailbox before sending a larger batch.

## Sending limits

By default the worker processes up to three recipients per run with two seconds between attempts and a rolling cap of 40 SMTP attempts per hour. At a five minute cadence this lets it make up to 36 attempts per hour in normal operation. `MAIL_QUEUE_INTERVAL_SECONDS=0` removes the pause inside a run. Set `MAIL_QUEUE_HOURLY_LIMIT` and `MAIL_QUEUE_PER_RUN` in the production `.env` to suit your SMTP plan. Account for password resets, verification emails and other outgoing mail on the domain because the worker counts its own attempts only.

A batch can queue up to 1,000 unique addresses. From campaign history use **Send to remaining recipients** to queue more for the same message. When a search is active, the batch shortcuts are restricted to those search results. Clear search for the full remaining audience. Recipients already queued in that campaign are excluded.

Student addresses must belong to active, verified accounts. Form and contact addresses are checked for valid syntax. Existing form submissions and contact records do not prove mailbox ownership. Namecheap requires double opt-in for mass mailings. The admin confirmation records the decision to send but does not collect or verify opt-in on behalf of recipients.

**Accepted by SMTP** means the server accepted the message. This application does not receive downstream bounce or inbox events. Temporary SMTP failures retry up to three times. A send with an uncertain outcome is held for review rather than automatically resent. Check the SMTP provider's logs before re-sending an uncertain message. This avoids possible duplicates.

- [Namecheap cron requirements](https://www.namecheap.com/support/knowledgebase/article.aspx/9453/29/how-to-run-scripts-via-cron-jobs/)
- [Namecheap sending restrictions](https://www.namecheap.com/support/knowledgebase/article.aspx/133/22/do-you-have-any-restrictions-on-sending-out-emails/)

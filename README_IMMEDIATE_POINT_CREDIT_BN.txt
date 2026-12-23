DARK MEDIA — IMMEDIATE POINT CREDIT UPDATE

Replace these files, preserving the dm/ directory structure:
- dm/earn-claim.php
- dm/post.php
- dm/story.php

Behaviour: when the user presses “Point Unlock”, the server validates the completed timer and credits the wallet immediately in one database transaction, using the existing unique reward claim key to prevent duplicate credit. The configured video/story ad URL then opens in a new tab. The original page shows “Points Added!” with a Check Balance button linking to referral.php.

No database migration is required. Keep a backup before uploading. Test with one logged-in account.

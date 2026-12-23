DARK MEDIA — REWARD RETURN POPUP FIX

Files to replace (keep the dm/ directory structure):
- dm/post.php
- dm/story.php
- dm/earn-ad-gate.php

Changes:
1. When earn-return.php confirms the ad-return session and credits the reward,
   the pending congratulations popup is removed.
2. A new "Points Added!" popup appears with a "Check Balance" button linking
   to referral.php.
3. The ad-gate commits the PHP session marker before redirecting externally,
   improving reliability when the user returns from the ad tab.

No database migration is required.
Backup the current site before replacing files. Test with one logged-in account.

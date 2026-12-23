DARK MEDIA PHP + MYSQL STARTER (shared hosting)

UPLOAD STEPS
1) cPanel > MySQL Databases: create database + database user; add user to database with ALL PRIVILEGES.
2) Upload/extract all ZIP contents into public_html.
3) Edit config.php: set DB_NAME, DB_USER, DB_PASS exactly as shown in cPanel (including account prefixes).
4) Visit https://your-domain/install.php. Create admin email and a NEW strong password (12+ characters).
5) When successful, DELETE install.php.
6) Admin: https://your-domain/admin/login.php
7) Admin > Posts: add title, thumbnail, and an optional Video URL (YouTube/Vimeo/Dailymotion/direct MP4/WebM). On the post page, tapping the animated play button starts the linked video. Existing posts without a Video URL keep their current behavior.
8) Website Settings and Ad Settings are also in the admin navigation.

NOTES
- No Firebase, no visitor login, MySQL/PHP only.
- No manual SQL paste is needed; install.php creates tables.
- The password entered at install is hashed; do not hard-code credentials in PHP. Since credentials were previously pasted into a chat, use a fresh password.
- Ad code is powerful JavaScript. Only paste official code from your own ad provider. `header_ad_code`, `body_ad_code`, `native_ad_code`, `social_bar_code`, and `popunder_code` fields are available. Native code is inserted between gallery cards; header code is emitted inside head; body, social bar and popunder code are emitted before body closes. Provider code may have its own placement requirements.
- A website cannot prove an ad was actually viewed unless the ad network provides a signed callback/postback. This starter records that the user clicked the unlock ad link; user returns to the post and presses Continue to reveal Play. It cannot verify ad view itself.
- Refreshing the post removes the one-time Play reveal token, so the visitor must unlock again.
- Play button goes to the Telegram URL set for that post (falls back to play URL if Telegram URL is empty).
- PHP upload_max_filesize and post_max_size on hosting must allow uploads up to 8 MB.

VIDEO URL FEATURE
- The media table receives one additive nullable `video_url` column automatically when Admin or a post page is opened. Existing rows and other columns are preserved.
- YouTube, Vimeo, Dailymotion and direct MP4/WebM/OGV links are converted to a player. Other HTTP(S) URLs are attempted as iframe embeds; playback depends on whether the provider permits embedding.
- The existing Watch Now ad-unlock, Download, Premium, Like, Share, Stories, and other flows remain in place.

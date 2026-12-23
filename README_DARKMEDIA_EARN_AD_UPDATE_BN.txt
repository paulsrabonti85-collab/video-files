DARK MEDIA – WATCH/READ EARN AD UNLOCK UPDATE

আপডেটের মধ্যে:
- Video section-এর নিচের Watch Now button সরানো হয়েছে; Play button থেকেই ভিডিও চালু হয়। ভিডিও URL/embed না থাকলে আগের Video Unlock modal খোলে।
- Video play button চাপার পর Video Reward timer শুরু হয়।
- Story unlock হওয়ার পর Story Reading timer শুরু হয়।
- Timer শেষ হলে Celebration modal আসে; Point Unlock button চাপলে সংশ্লিষ্ট Admin Ad URL নতুন tab-এ খোলে।
- Ad tab থেকে মূল পেজে ফিরে এলে session pending reward server-side claim করে Wallet-এ যোগ করে।
- earn-claim.php এখন সরাসরি balance বাড়ায় না; earn-return.php transaction + existing unique claim constraint ব্যবহার করে balance/ledger update করে।

INSTALL:
1. বর্তমান website ও database backup নিন।
2. Patch ZIP extract করে একই directory structure অনুযায়ী files overwrite করুন; অথবা Full ZIP দিয়ে পুরো site replace করার আগে আপনার uploads/config/database config নিরাপদে রাখুন।
3. PHP 7.4+ recommended; PHP 8.x tested for syntax.
4. Admin Panel-এ Post Unlock Ad URL এবং Story Unlock Ad URL configured থাকতে হবে।
5. Browser-এ pop-up/new tab অনুমতি দিন; Reward unlock button click-এ নতুন tab খোলে। বিজ্ঞাপন tab থেকে মূল tab-এ ফিরলেই wallet claim হয়।

NOTES / LIMITATIONS:
- Browser-এর Refresh/Tab close-এর beforeunload confirmation browser-native; website নিজে সব browser-এ custom two-button modal বাধ্যতামূলক করতে পারে না। Back navigation-এ native confirm ব্যবহার করা হয়েছে।
- External iframe provider (যেমন YouTube) cross-origin হওয়ায় প্রকৃত playback state সবসময় নির্ভরযোগ্যভাবে পড়া যায় না; video timer Play button click থেকে visible/focused page time ধরে।
- Ad link থেকে ফিরে আসা শনাক্তকরণ session-based tab-return flow; এটি ad network-এর প্রকৃত impression/click যাচাই করে না।
- Live hosting/database-এ পরীক্ষা না করে production deploy করবেন না; আগে staging/test account-এ video, story, ad return, wallet এবং withdrawal পরীক্ষা করুন।

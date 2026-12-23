DARK MEDIA — POINT CREDIT FIX

সমস্যা: Point Unlock বাটনে ক্লিকের পর আগের earn-claim.php শুধু pending reward session তৈরি করছিল; dm_users.points এবং dm_points_ledger আপডেট করছিল না। ফলে UI-তে success দেখালেও Account balance বাড়ছিল না।

সমাধান:
- earn-claim.php এখন server-side transaction-এর মধ্যে dm_earn_claims-এ unique claim insert করে।
- একই transaction-এ dm_users.points বাড়ায় এবং dm_points_ledger-এ entry লেখে।
- সফল হলে updated balance JSON-এ ফেরত দেয়।
- আগের ad gate চালু রাখার জন্য short-lived pending ad session তৈরি করে; Ad URL-ও আগের মতোই খোলে।
- একই user একই video/story থেকে দ্বিতীয়বার reward পাবে না; existing uq_earn_once unique key duplicate credit আটকায়।

ইনস্টল:
1. বর্তমান সাইট ও Database backup নিন।
2. Patch ZIP-এর dm/earn-claim.php ফাইলটি আপনার সাইটের dm/earn-claim.php-এর জায়গায় replace করুন।
3. যদি আপনার cPanel document root-এই Dark Media থাকে এবং সেখানে dm ফোল্ডার থাকে, তাহলে path হবে public_html/dm/earn-claim.php।
4. SQL import প্রয়োজন নেই; existing wallet tables/unique key ব্যবহার করা হয়েছে।
5. Test account দিয়ে timer সম্পন্ন করে Point Unlock চাপুন, তারপর Referral page-এ balance দেখুন।

গুরুত্বপূর্ণ: Full ZIP-এর directory structure আপনার বর্তমান deployment-এর সঙ্গে মিলিয়ে ব্যবহার করুন। Live server/database-এ পরীক্ষা করা হয়নি।

-- Pépite : données de DÉMONSTRATION (projets et studios fictifs).
-- Facultatif : sert à tester le catalogue avant que de vrais projets soient publiés.
-- Prérequis : avoir extrait pepite-demo.zip dans /home/footba36/pepite/ (images dans public/uploads/demo/).
-- Pour tout retirer : importez demo-retirer.sql, puis supprimez le dossier public/uploads/demo/.
SET NAMES utf8mb4;

-- Les fiches, versions, textes, images, favoris, signalements, statistiques et sélections
-- des projets de démonstration sont supprimés en cascade.
DELETE c FROM campaigns c JOIN projects p ON p.id = c.project_id WHERE p.is_demo = 1;
DELETE o FROM boost_orders o JOIN projects p ON p.id = o.project_id WHERE p.is_demo = 1;
DELETE FROM projects WHERE is_demo = 1;
DELETE u FROM users u JOIN studio_profiles sp ON sp.user_id = u.id WHERE sp.is_demo = 1;

INSERT INTO users (email, password_hash, display_name, role, status, preferred_lang, created_at) VALUES ('demo+studio-nakhla@pepite.invalid', '!demo-3d582afe73e992bf', 'Studio Nakhla', 'developer', 'active', 'fr', NOW() - INTERVAL 60 DAY);
SET @u_studio_nakhla = LAST_INSERT_ID();
INSERT INTO studio_profiles (user_id, slug, bio, bio_lang, is_demo) VALUES (@u_studio_nakhla, 'studio-nakhla', 'Petit studio d\'Alger qui conçoit des applications de mobilité pour les trajets entre villes.', 'fr', 1);

-- Wasla
INSERT INTO projects (owner_id, slug, accent_color, approved_at, live_at, is_demo) VALUES (@u_studio_nakhla, 'wasla', '#0f8a6a', NOW() - INTERVAL 25 DAY, NOW() - INTERVAL 25 DAY, 1);
SET @p = LAST_INSERT_ID();
INSERT INTO project_revisions (project_id, status, name, category_id, sector, keywords, is_free, original_lang, product_langs, website_url, android_url, ios_url, logo_path, created_by, submitted_at, decided_at) VALUES (@p, 'approved', 'Wasla', (SELECT id FROM categories WHERE slug = 'mobilite'), 'Transport', 'covoiturage, trajets, voyage', 1, 'fr', 'ar,fr', 'https://wasla.example', 'https://play.google.com/store/apps/details?id=dz.wasla.demo', 'https://apps.apple.com/app/wasla/id1000000001', 'demo/wasla/logo.png', @u_studio_nakhla, NOW() - INTERVAL 26 DAY, NOW() - INTERVAL 25 DAY);
SET @r = LAST_INSERT_ID();
UPDATE projects SET live_revision_id = @r, current_revision_id = @r WHERE id = @p;
INSERT INTO project_revision_texts (revision_id, lang, tagline, description, features) VALUES (@r, 'fr', 'Partagez un trajet entre deux villes et divisez les frais d\'essence.', 'Wasla met en relation les conducteurs qui font déjà la route et les passagers qui cherchent une place. Chaque trajet indique l\'heure de départ, le point de rendez-vous et la participation demandée.

Les profils sont vérifiés par numéro de téléphone et les avis des passagers restent visibles sur chaque conducteur.', 'Recherche par ville de départ et d\'arrivée
Réservation d\'une place en un geste
Messagerie entre conducteur et passagers
Avis et profils vérifiés');
INSERT INTO project_revision_texts (revision_id, lang, tagline, description, features) VALUES (@r, 'ar', 'شارك رحلتك بين مدينتين وتقاسم تكاليف الوقود.', 'يربط «وصلة» بين السائقين الذين يسلكون الطريق أصلًا والركاب الباحثين عن مقعد. يعرض كل مشوار ساعة الانطلاق ونقطة اللقاء والمساهمة المطلوبة.

يتم التحقق من الحسابات برقم الهاتف، وتبقى تقييمات الركاب ظاهرة على صفحة كل سائق.', 'البحث حسب مدينة الانطلاق والوصول
حجز مقعد بلمسة واحدة
مراسلة بين السائق والركاب
تقييمات وحسابات موثّقة');
INSERT INTO project_revision_texts (revision_id, lang, tagline, description, features) VALUES (@r, 'en', 'Share a ride between two cities and split the fuel costs.', 'Wasla connects drivers who are already making the trip with passengers looking for a seat. Each ride shows the departure time, the meeting point and the requested contribution.

Profiles are verified by phone number and passenger reviews stay visible on every driver.', 'Search by departure and arrival city
Book a seat in one tap
Messaging between driver and passengers
Reviews and verified profiles');
INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (@r, 'demo/wasla/shot-1.jpg', 586, 1306, 1);
INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (@r, 'demo/wasla/shot-2.jpg', 586, 1306, 2);
INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (@r, 'demo/wasla/shot-3.jpg', 586, 1306, 3);
INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (@r, 'demo/wasla/shot-4.jpg', 586, 1306, 4);
INSERT INTO editorial_picks (project_id, sort_order) VALUES (@p, 10);
INSERT INTO project_stats_daily (project_id, day, views, favorites, clicks_web, clicks_android, clicks_ios) VALUES
  (@p, CURDATE() - INTERVAL 0 DAY, 104, 3, 6, 7, 12),
  (@p, CURDATE() - INTERVAL 1 DAY, 216, 5, 15, 22, 23),
  (@p, CURDATE() - INTERVAL 2 DAY, 218, 2, 10, 33, 15),
  (@p, CURDATE() - INTERVAL 3 DAY, 185, 6, 14, 17, 12),
  (@p, CURDATE() - INTERVAL 4 DAY, 105, 2, 3, 8, 11),
  (@p, CURDATE() - INTERVAL 5 DAY, 192, 2, 8, 18, 19),
  (@p, CURDATE() - INTERVAL 6 DAY, 202, 7, 9, 33, 9),
  (@p, CURDATE() - INTERVAL 7 DAY, 133, 5, 3, 8, 7),
  (@p, CURDATE() - INTERVAL 8 DAY, 135, 4, 8, 21, 9),
  (@p, CURDATE() - INTERVAL 9 DAY, 173, 6, 13, 23, 20),
  (@p, CURDATE() - INTERVAL 10 DAY, 208, 1, 15, 37, 9),
  (@p, CURDATE() - INTERVAL 11 DAY, 169, 5, 9, 11, 15),
  (@p, CURDATE() - INTERVAL 12 DAY, 217, 3, 11, 24, 12),
  (@p, CURDATE() - INTERVAL 13 DAY, 199, 5, 10, 20, 8),
  (@p, CURDATE() - INTERVAL 14 DAY, 109, 0, 4, 13, 5),
  (@p, CURDATE() - INTERVAL 15 DAY, 217, 5, 12, 24, 13),
  (@p, CURDATE() - INTERVAL 16 DAY, 158, 5, 9, 26, 15),
  (@p, CURDATE() - INTERVAL 17 DAY, 141, 1, 7, 20, 12),
  (@p, CURDATE() - INTERVAL 18 DAY, 182, 6, 11, 24, 8),
  (@p, CURDATE() - INTERVAL 19 DAY, 138, 1, 10, 20, 11),
  (@p, CURDATE() - INTERVAL 20 DAY, 213, 4, 10, 17, 14),
  (@p, CURDATE() - INTERVAL 21 DAY, 216, 2, 14, 21, 17),
  (@p, CURDATE() - INTERVAL 22 DAY, 160, 5, 10, 24, 9),
  (@p, CURDATE() - INTERVAL 23 DAY, 110, 1, 7, 17, 12),
  (@p, CURDATE() - INTERVAL 24 DAY, 167, 3, 10, 26, 18);
INSERT INTO users (email, password_hash, display_name, role, status, preferred_lang, created_at) VALUES ('demo+warraq-studio@pepite.invalid', '!demo-6f9a1ac765be4106', 'Warraq Studio', 'developer', 'active', 'fr', NOW() - INTERVAL 60 DAY);
SET @u_warraq_studio = LAST_INSERT_ID();
INSERT INTO studio_profiles (user_id, slug, bio, bio_lang, is_demo) VALUES (@u_warraq_studio, 'warraq-studio', 'استوديو صغير يصنع تطبيقات للقراءة باللغة العربية.', 'ar', 1);

-- Kotob
INSERT INTO projects (owner_id, slug, accent_color, approved_at, live_at, is_demo) VALUES (@u_warraq_studio, 'kotob', '#6d43c9', NOW() - INTERVAL 4 DAY, NOW() - INTERVAL 4 DAY, 1);
SET @p = LAST_INSERT_ID();
INSERT INTO project_revisions (project_id, status, name, category_id, sector, keywords, is_free, original_lang, product_langs, website_url, android_url, ios_url, logo_path, created_by, submitted_at, decided_at) VALUES (@p, 'approved', 'Kotob', (SELECT id FROM categories WHERE slug = 'education'), 'النشر', 'كتب, قراءة, مكتبة', 0, 'ar', 'ar', NULL, 'https://play.google.com/store/apps/details?id=dz.kotob.demo', 'https://apps.apple.com/app/kotob/id1000000002', 'demo/kotob/logo.png', @u_warraq_studio, NOW() - INTERVAL 5 DAY, NOW() - INTERVAL 4 DAY);
SET @r = LAST_INSERT_ID();
UPDATE projects SET live_revision_id = @r, current_revision_id = @r WHERE id = @p;
INSERT INTO project_revision_texts (revision_id, lang, tagline, description, features) VALUES (@r, 'ar', 'مكتبة كتب عربية للقراءة دون اتصال، مع علامات مرجعية ووضع ليلي.', '«كتب» مكتبة رقمية تضم روايات ودراسات وكتبًا للأطفال باللغة العربية. يمكنك تنزيل الكتب للقراءة دون اتصال، وتعديل حجم الخط، والانتقال إلى الوضع الليلي.

يبدأ الاشتراك بعد أسبوعين من التجربة المجانية.', 'قراءة دون اتصال
وضع ليلي وحجم خط قابل للتعديل
علامات مرجعية متزامنة بين الأجهزة');
INSERT INTO project_revision_texts (revision_id, lang, tagline, description, features) VALUES (@r, 'fr', 'Une bibliothèque de livres arabes à lire hors ligne, avec signets et mode nuit.', 'Kotob est une bibliothèque numérique de romans, d\'essais et de livres pour enfants en arabe. Téléchargez vos livres pour lire hors ligne, ajustez la taille du texte et passez en mode nuit.

L\'abonnement commence après deux semaines d\'essai gratuit.', 'Lecture hors ligne
Mode nuit et taille de texte réglable
Signets synchronisés entre appareils');
INSERT INTO project_revision_texts (revision_id, lang, tagline, description, features) VALUES (@r, 'en', 'A library of Arabic books to read offline, with bookmarks and night mode.', 'Kotob is a digital library of Arabic novels, essays and children\'s books. Download books to read offline, adjust the text size and switch to night mode.

The subscription starts after a two-week free trial.', 'Offline reading
Night mode and adjustable text size
Bookmarks synced across devices');
INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (@r, 'demo/kotob/shot-1.jpg', 586, 1306, 1);
INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (@r, 'demo/kotob/shot-2.jpg', 586, 1306, 2);
INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (@r, 'demo/kotob/shot-3.jpg', 586, 1306, 3);
INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (@r, 'demo/kotob/shot-4.jpg', 586, 1306, 4);
INSERT INTO editorial_picks (project_id, sort_order) VALUES (@p, 20);
INSERT INTO project_stats_daily (project_id, day, views, favorites, clicks_web, clicks_android, clicks_ios) VALUES
  (@p, CURDATE() - INTERVAL 0 DAY, 73, 1, 0, 7, 4),
  (@p, CURDATE() - INTERVAL 1 DAY, 144, 5, 0, 10, 16),
  (@p, CURDATE() - INTERVAL 2 DAY, 122, 3, 0, 21, 10),
  (@p, CURDATE() - INTERVAL 3 DAY, 133, 3, 0, 20, 9);
INSERT INTO users (email, password_hash, display_name, role, status, preferred_lang, created_at) VALUES ('demo+raqm-studio@pepite.invalid', '!demo-824f934368f68d22', 'Raqm Studio', 'developer', 'active', 'fr', NOW() - INTERVAL 60 DAY);
SET @u_raqm_studio = LAST_INSERT_ID();
INSERT INTO studio_profiles (user_id, slug, bio, bio_lang, is_demo) VALUES (@u_raqm_studio, 'raqm-studio', 'Studio indépendant spécialisé dans les outils de finances personnelles.', 'fr', 1);

-- Mizania
INSERT INTO projects (owner_id, slug, accent_color, approved_at, live_at, is_demo) VALUES (@u_raqm_studio, 'mizania', '#e09a12', NOW() - INTERVAL 6 DAY, NOW() - INTERVAL 6 DAY, 1);
SET @p = LAST_INSERT_ID();
INSERT INTO project_revisions (project_id, status, name, category_id, sector, keywords, is_free, original_lang, product_langs, website_url, android_url, ios_url, logo_path, created_by, submitted_at, decided_at) VALUES (@p, 'approved', 'Mizania', (SELECT id FROM categories WHERE slug = 'finance'), 'Finances personnelles', 'budget, dépenses, épargne', 1, 'fr', 'ar,fr', 'https://mizania.example', 'https://play.google.com/store/apps/details?id=dz.mizania.demo', NULL, 'demo/mizania/logo.png', @u_raqm_studio, NOW() - INTERVAL 7 DAY, NOW() - INTERVAL 6 DAY);
SET @r = LAST_INSERT_ID();
UPDATE projects SET live_revision_id = @r, current_revision_id = @r WHERE id = @p;
INSERT INTO project_revision_texts (revision_id, lang, tagline, description, features) VALUES (@r, 'fr', 'Suivez vos dépenses du mois et voyez où part votre salaire.', 'Mizania classe vos dépenses et vous montre ce qu\'il reste à dépenser jusqu\'à la fin du mois. Fixez un plafond par poste et recevez une alerte avant de le dépasser.

Vos données restent sur votre compte et ne sont jamais revendues.', 'Plafond par catégorie avec alerte
Ce qu\'il reste à dépenser, en un coup d\'œil
Export de l\'historique');
INSERT INTO project_revision_texts (revision_id, lang, tagline, description, features) VALUES (@r, 'ar', 'تابع مصاريفك الشهرية واعرف أين يذهب راتبك.', 'يصنّف «ميزانية» مصاريفك ويعرض لك ما تبقّى للإنفاق حتى نهاية الشهر. حدِّد سقفًا لكل بند وتلقَّ تنبيهًا قبل تجاوزه.

تبقى بياناتك في حسابك ولا تُباع أبدًا.', 'سقف لكل فئة مع تنبيه
ما تبقّى للإنفاق في لمحة
تصدير السجل');
INSERT INTO project_revision_texts (revision_id, lang, tagline, description, features) VALUES (@r, 'en', 'Track your monthly spending and see where your salary goes.', 'Mizania sorts your expenses and shows what\'s left to spend until the end of the month. Set a cap per category and get an alert before you go over it.

Your data stays in your account and is never sold.', 'Per-category caps with alerts
What\'s left to spend at a glance
Export your history');
INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (@r, 'demo/mizania/shot-1.jpg', 586, 1306, 1);
INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (@r, 'demo/mizania/shot-2.jpg', 586, 1306, 2);
INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (@r, 'demo/mizania/shot-3.jpg', 586, 1306, 3);
INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (@r, 'demo/mizania/shot-4.jpg', 586, 1306, 4);
INSERT INTO editorial_picks (project_id, sort_order) VALUES (@p, 30);
INSERT INTO project_stats_daily (project_id, day, views, favorites, clicks_web, clicks_android, clicks_ios) VALUES
  (@p, CURDATE() - INTERVAL 0 DAY, 60, 2, 4, 5, 0),
  (@p, CURDATE() - INTERVAL 1 DAY, 109, 4, 6, 17, 0),
  (@p, CURDATE() - INTERVAL 2 DAY, 51, 1, 3, 8, 0),
  (@p, CURDATE() - INTERVAL 3 DAY, 64, 1, 2, 5, 0),
  (@p, CURDATE() - INTERVAL 4 DAY, 80, 3, 5, 14, 0),
  (@p, CURDATE() - INTERVAL 5 DAY, 62, 2, 3, 7, 0);
INSERT INTO users (email, password_hash, display_name, role, status, preferred_lang, created_at) VALUES ('demo+hikma-labs@pepite.invalid', '!demo-aa062b5b671dd8cb', 'Hikma Labs', 'developer', 'active', 'fr', NOW() - INTERVAL 60 DAY);
SET @u_hikma_labs = LAST_INSERT_ID();
INSERT INTO studio_profiles (user_id, slug, bio, bio_lang, is_demo) VALUES (@u_hikma_labs, 'hikma-labs', 'Équipe de développeurs et de médecins qui simplifie la prise de rendez-vous.', 'fr', 1);

-- Tabib Rdv
INSERT INTO projects (owner_id, slug, accent_color, approved_at, live_at, is_demo) VALUES (@u_hikma_labs, 'tabib-rdv', '#e0475b', NOW() - INTERVAL 20 DAY, NOW() - INTERVAL 20 DAY, 1);
SET @p = LAST_INSERT_ID();
INSERT INTO project_revisions (project_id, status, name, category_id, sector, keywords, is_free, original_lang, product_langs, website_url, android_url, ios_url, logo_path, created_by, submitted_at, decided_at) VALUES (@p, 'approved', 'Tabib Rdv', (SELECT id FROM categories WHERE slug = 'sante'), 'Santé', 'médecin, rendez-vous, santé', 1, 'fr', 'ar,fr,en', 'https://tabib.example', 'https://play.google.com/store/apps/details?id=dz.tabib.demo', 'https://apps.apple.com/app/tabib/id1000000004', 'demo/tabib/logo.png', @u_hikma_labs, NOW() - INTERVAL 21 DAY, NOW() - INTERVAL 20 DAY);
SET @r = LAST_INSERT_ID();
UPDATE projects SET live_revision_id = @r, current_revision_id = @r WHERE id = @p;
INSERT INTO project_revision_texts (revision_id, lang, tagline, description, features) VALUES (@r, 'fr', 'Trouvez un médecin près de chez vous et réservez un créneau en deux minutes.', 'Tabib Rdv rassemble les agendas de médecins généralistes et spécialistes. Choisissez une spécialité, une commune et un créneau libre ; un rappel arrive la veille.', 'Recherche par spécialité et commune
Créneaux en temps réel
Rappel la veille');
INSERT INTO project_revision_texts (revision_id, lang, tagline, description, features) VALUES (@r, 'ar', 'اعثر على طبيب قريب منك واحجز موعدًا في دقيقتين.', 'يجمع «طبيب موعد» جداول الأطباء العامين والمختصين. اختر التخصص والبلدية وموعدًا متاحًا، ويصلك تذكير قبل الموعد بيوم.', 'البحث حسب التخصص والبلدية
مواعيد في الوقت الفعلي
تذكير قبل الموعد بيوم');
INSERT INTO project_revision_texts (revision_id, lang, tagline, description, features) VALUES (@r, 'en', 'Find a doctor nearby and book a slot in two minutes.', 'Tabib Rdv brings together the schedules of GPs and specialists. Pick a specialty, a town and a free slot; a reminder arrives the day before.', 'Search by specialty and town
Real-time slots
Reminder the day before');
INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (@r, 'demo/tabib/shot-1.jpg', 586, 1306, 1);
INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (@r, 'demo/tabib/shot-2.jpg', 586, 1306, 2);
INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (@r, 'demo/tabib/shot-3.jpg', 586, 1306, 3);
INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (@r, 'demo/tabib/shot-4.jpg', 586, 1306, 4);
INSERT INTO project_stats_daily (project_id, day, views, favorites, clicks_web, clicks_android, clicks_ios) VALUES
  (@p, CURDATE() - INTERVAL 0 DAY, 104, 2, 5, 9, 12),
  (@p, CURDATE() - INTERVAL 1 DAY, 156, 1, 10, 17, 10),
  (@p, CURDATE() - INTERVAL 2 DAY, 162, 0, 9, 12, 12),
  (@p, CURDATE() - INTERVAL 3 DAY, 159, 2, 11, 11, 10),
  (@p, CURDATE() - INTERVAL 4 DAY, 108, 1, 5, 13, 6),
  (@p, CURDATE() - INTERVAL 5 DAY, 182, 1, 9, 15, 21),
  (@p, CURDATE() - INTERVAL 6 DAY, 112, 2, 5, 13, 6),
  (@p, CURDATE() - INTERVAL 7 DAY, 93, 2, 3, 7, 7),
  (@p, CURDATE() - INTERVAL 8 DAY, 99, 1, 7, 9, 8),
  (@p, CURDATE() - INTERVAL 9 DAY, 119, 3, 9, 12, 12),
  (@p, CURDATE() - INTERVAL 10 DAY, 129, 3, 8, 22, 6),
  (@p, CURDATE() - INTERVAL 11 DAY, 107, 4, 4, 7, 8),
  (@p, CURDATE() - INTERVAL 12 DAY, 160, 2, 5, 23, 18),
  (@p, CURDATE() - INTERVAL 13 DAY, 99, 2, 3, 10, 5),
  (@p, CURDATE() - INTERVAL 14 DAY, 119, 0, 8, 8, 7),
  (@p, CURDATE() - INTERVAL 15 DAY, 160, 3, 8, 24, 19),
  (@p, CURDATE() - INTERVAL 16 DAY, 176, 1, 10, 21, 15),
  (@p, CURDATE() - INTERVAL 17 DAY, 121, 3, 4, 19, 9),
  (@p, CURDATE() - INTERVAL 18 DAY, 149, 0, 9, 17, 7),
  (@p, CURDATE() - INTERVAL 19 DAY, 110, 0, 7, 18, 5);
INSERT INTO users (email, password_hash, display_name, role, status, preferred_lang, created_at) VALUES ('demo+alif-studio@pepite.invalid', '!demo-bbba8bebd7bd94ad', 'Alif Studio', 'developer', 'active', 'fr', NOW() - INTERVAL 60 DAY);
SET @u_alif_studio = LAST_INSERT_ID();
INSERT INTO studio_profiles (user_id, slug, bio, bio_lang, is_demo) VALUES (@u_alif_studio, 'alif-studio', 'Applications d\'apprentissage des langues pensées pour l\'Algérie.', 'fr', 1);

-- Lugha
INSERT INTO projects (owner_id, slug, accent_color, approved_at, live_at, is_demo) VALUES (@u_alif_studio, 'lugha', '#f0602c', NOW() - INTERVAL 9 DAY, NOW() - INTERVAL 9 DAY, 1);
SET @p = LAST_INSERT_ID();
INSERT INTO project_revisions (project_id, status, name, category_id, sector, keywords, is_free, original_lang, product_langs, website_url, android_url, ios_url, logo_path, created_by, submitted_at, decided_at) VALUES (@p, 'approved', 'Lugha', (SELECT id FROM categories WHERE slug = 'education'), 'Langues', 'langues, anglais, français', 1, 'fr', 'ar,kab,fr,en', NULL, 'https://play.google.com/store/apps/details?id=dz.lugha.demo', 'https://apps.apple.com/app/lugha/id1000000005', 'demo/lugha/logo.png', @u_alif_studio, NOW() - INTERVAL 10 DAY, NOW() - INTERVAL 9 DAY);
SET @r = LAST_INSERT_ID();
UPDATE projects SET live_revision_id = @r, current_revision_id = @r WHERE id = @p;
INSERT INTO project_revision_texts (revision_id, lang, tagline, description, features) VALUES (@r, 'fr', 'Apprenez l\'anglais ou le français en dix minutes par jour, depuis l\'arabe ou le tamazight.', 'Chaque leçon de Lugha mêle écoute, vocabulaire et phrases du quotidien, avec une révision espacée des mots oubliés.', 'Leçons de 10 minutes
Révision espacée
Départ depuis l\'arabe ou le tamazight');
INSERT INTO project_revision_texts (revision_id, lang, tagline, description, features) VALUES (@r, 'ar', 'تعلّم الإنجليزية أو الفرنسية في عشر دقائق يوميًا انطلاقًا من العربية أو الأمازيغية.', 'يجمع كل درس في «لغة» بين الاستماع والمفردات وجمل الحياة اليومية، مع مراجعة متباعدة للكلمات المنسية.', 'دروس من 10 دقائق
مراجعة متباعدة
الانطلاق من العربية أو الأمازيغية');
INSERT INTO project_revision_texts (revision_id, lang, tagline, description, features) VALUES (@r, 'en', 'Learn English or French in ten minutes a day, starting from Arabic or Tamazight.', 'Each Lugha lesson mixes listening, vocabulary and everyday phrases, with spaced review of forgotten words.', '10-minute lessons
Spaced review
Start from Arabic or Tamazight');
INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (@r, 'demo/lugha/shot-1.jpg', 586, 1306, 1);
INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (@r, 'demo/lugha/shot-2.jpg', 586, 1306, 2);
INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (@r, 'demo/lugha/shot-3.jpg', 586, 1306, 3);
INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (@r, 'demo/lugha/shot-4.jpg', 586, 1306, 4);
INSERT INTO project_stats_daily (project_id, day, views, favorites, clicks_web, clicks_android, clicks_ios) VALUES
  (@p, CURDATE() - INTERVAL 0 DAY, 56, 1, 0, 5, 3),
  (@p, CURDATE() - INTERVAL 1 DAY, 88, 2, 0, 13, 8),
  (@p, CURDATE() - INTERVAL 2 DAY, 79, 1, 0, 12, 5),
  (@p, CURDATE() - INTERVAL 3 DAY, 43, 2, 0, 7, 3),
  (@p, CURDATE() - INTERVAL 4 DAY, 48, 2, 0, 5, 4),
  (@p, CURDATE() - INTERVAL 5 DAY, 58, 2, 0, 7, 5),
  (@p, CURDATE() - INTERVAL 6 DAY, 91, 3, 0, 9, 10),
  (@p, CURDATE() - INTERVAL 7 DAY, 66, 2, 0, 5, 4),
  (@p, CURDATE() - INTERVAL 8 DAY, 83, 1, 0, 7, 6);
INSERT INTO users (email, password_hash, display_name, role, status, preferred_lang, created_at) VALUES ('demo+terroirs-numeriques@pepite.invalid', '!demo-11c351ca1f157058', 'Terroirs Numériques', 'developer', 'active', 'fr', NOW() - INTERVAL 60 DAY);
SET @u_terroirs_numeriques = LAST_INSERT_ID();
INSERT INTO studio_profiles (user_id, slug, bio, bio_lang, is_demo) VALUES (@u_terroirs_numeriques, 'terroirs-numeriques', 'Boutique en ligne au service des petits producteurs.', 'fr', 1);

-- Souk Bio
INSERT INTO projects (owner_id, slug, accent_color, approved_at, live_at, is_demo) VALUES (@u_terroirs_numeriques, 'souk-bio', '#5b8a24', NOW() - INTERVAL 15 DAY, NOW() - INTERVAL 15 DAY, 1);
SET @p = LAST_INSERT_ID();
INSERT INTO project_revisions (project_id, status, name, category_id, sector, keywords, is_free, original_lang, product_langs, website_url, android_url, ios_url, logo_path, created_by, submitted_at, decided_at) VALUES (@p, 'approved', 'Souk Bio', (SELECT id FROM categories WHERE slug = 'commerce'), 'Agroalimentaire', 'terroir, huile d\'olive, livraison', 1, 'fr', 'ar,fr', 'https://soukbio.example', NULL, NULL, 'demo/souk/logo.png', @u_terroirs_numeriques, NOW() - INTERVAL 16 DAY, NOW() - INTERVAL 15 DAY);
SET @r = LAST_INSERT_ID();
UPDATE projects SET live_revision_id = @r, current_revision_id = @r WHERE id = @p;
INSERT INTO project_revision_texts (revision_id, lang, tagline, description, features) VALUES (@r, 'fr', 'Huile d\'olive, dattes et miel de petites exploitations, livrés chez vous.', 'Souk Bio vend l\'huile d\'olive, les dattes, le miel et les produits secs de petites exploitations. Chaque produit indique sa région d\'origine et son producteur.

Livraison à domicile dans 18 wilayas, paiement à la livraison.', 'Origine et producteur affichés
Livraison dans 18 wilayas
Paiement à la livraison');
INSERT INTO project_revision_texts (revision_id, lang, tagline, description, features) VALUES (@r, 'ar', 'زيت الزيتون والتمور والعسل من مزارع صغيرة، تصلك إلى البيت.', 'يبيع «سوق بيو» زيت الزيتون والتمور والعسل والمنتجات الجافة من مزارع صغيرة، مع ذكر منطقة كل منتج ومنتِجه.

توصيل إلى المنازل في 18 ولاية مع الدفع عند الاستلام.', 'المنشأ والمنتِج ظاهران
توصيل إلى 18 ولاية
الدفع عند الاستلام');
INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (@r, 'demo/souk/shot-1.jpg', 1674, 1046, 1);
INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (@r, 'demo/souk/shot-2.jpg', 1674, 1046, 2);
INSERT INTO project_stats_daily (project_id, day, views, favorites, clicks_web, clicks_android, clicks_ios) VALUES
  (@p, CURDATE() - INTERVAL 0 DAY, 36, 1, 2, 0, 0),
  (@p, CURDATE() - INTERVAL 1 DAY, 34, 1, 2, 0, 0),
  (@p, CURDATE() - INTERVAL 2 DAY, 33, 1, 1, 0, 0),
  (@p, CURDATE() - INTERVAL 3 DAY, 56, 2, 3, 0, 0),
  (@p, CURDATE() - INTERVAL 4 DAY, 40, 1, 1, 0, 0),
  (@p, CURDATE() - INTERVAL 5 DAY, 30, 1, 2, 0, 0),
  (@p, CURDATE() - INTERVAL 6 DAY, 44, 2, 2, 0, 0),
  (@p, CURDATE() - INTERVAL 7 DAY, 34, 1, 2, 0, 0),
  (@p, CURDATE() - INTERVAL 8 DAY, 49, 1, 3, 0, 0),
  (@p, CURDATE() - INTERVAL 9 DAY, 34, 1, 1, 0, 0),
  (@p, CURDATE() - INTERVAL 10 DAY, 55, 0, 2, 0, 0),
  (@p, CURDATE() - INTERVAL 11 DAY, 31, 0, 2, 0, 0),
  (@p, CURDATE() - INTERVAL 12 DAY, 30, 0, 1, 0, 0),
  (@p, CURDATE() - INTERVAL 13 DAY, 46, 1, 3, 0, 0),
  (@p, CURDATE() - INTERVAL 14 DAY, 40, 2, 2, 0, 0);
INSERT INTO users (email, password_hash, display_name, role, status, preferred_lang, created_at) VALUES ('demo+tassili-apps@pepite.invalid', '!demo-08baf3947852e9c6', 'Tassili Apps', 'developer', 'active', 'fr', NOW() - INTERVAL 60 DAY);
SET @u_tassili_apps = LAST_INSERT_ID();
INSERT INTO studio_profiles (user_id, slug, bio, bio_lang, is_demo) VALUES (@u_tassili_apps, 'tassili-apps', 'Applications de plein air et de randonnée.', 'fr', 1);

-- Atlas Rando
INSERT INTO projects (owner_id, slug, accent_color, approved_at, live_at, is_demo) VALUES (@u_tassili_apps, 'atlas-rando', '#23688a', NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY, 1);
SET @p = LAST_INSERT_ID();
INSERT INTO project_revisions (project_id, status, name, category_id, sector, keywords, is_free, original_lang, product_langs, website_url, android_url, ios_url, logo_path, created_by, submitted_at, decided_at) VALUES (@p, 'approved', 'Atlas Rando', (SELECT id FROM categories WHERE slug = 'voyage'), 'Tourisme', 'randonnée, GPS, montagne', 1, 'fr', 'fr,en', NULL, 'https://play.google.com/store/apps/details?id=dz.atlas.demo', NULL, 'demo/atlas/logo.png', @u_tassili_apps, NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 1 DAY);
SET @r = LAST_INSERT_ID();
UPDATE projects SET live_revision_id = @r, current_revision_id = @r WHERE id = @p;
INSERT INTO project_revision_texts (revision_id, lang, tagline, description, features) VALUES (@r, 'fr', 'Des itinéraires de randonnée avec dénivelé, durée et points d\'eau, utilisables sans réseau.', 'Atlas Rando répertorie des itinéraires de randonnée avec dénivelé, durée estimée et points d\'eau. Les traces se téléchargent pour une utilisation sans réseau.', 'Traces GPS hors ligne
Dénivelé et durée estimée
Points d\'eau signalés');
INSERT INTO project_revision_texts (revision_id, lang, tagline, description, features) VALUES (@r, 'en', 'Hiking routes with elevation, duration and water points, usable without signal.', 'Atlas Rando lists hiking routes with elevation gain, estimated time and water points. Tracks can be downloaded for use without signal.', 'Offline GPS tracks
Elevation gain and estimated time
Water points marked');
INSERT INTO project_stats_daily (project_id, day, views, favorites, clicks_web, clicks_android, clicks_ios) VALUES
  (@p, CURDATE() - INTERVAL 0 DAY, 11, 0, 0, 1, 0);
INSERT INTO users (email, password_hash, display_name, role, status, preferred_lang, created_at) VALUES ('demo+bureau-numerique@pepite.invalid', '!demo-e32ca724999f1ba4', 'Bureau Numérique', 'developer', 'active', 'fr', NOW() - INTERVAL 60 DAY);
SET @u_bureau_numerique = LAST_INSERT_ID();
INSERT INTO studio_profiles (user_id, slug, bio, bio_lang, is_demo) VALUES (@u_bureau_numerique, 'bureau-numerique', 'Logiciels de gestion pour les petites entreprises.', 'fr', 1);

-- Facturo
INSERT INTO projects (owner_id, slug, accent_color, approved_at, live_at, is_demo) VALUES (@u_bureau_numerique, 'facturo', '#b4482b', NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY, 1);
SET @p = LAST_INSERT_ID();
INSERT INTO project_revisions (project_id, status, name, category_id, sector, keywords, is_free, original_lang, product_langs, website_url, android_url, ios_url, logo_path, created_by, submitted_at, decided_at) VALUES (@p, 'approved', 'Facturo', (SELECT id FROM categories WHERE slug = 'productivite'), 'Gestion d\'entreprise', 'facturation, devis, PME', 0, 'fr', 'fr,ar,en', 'https://facturo.example', NULL, NULL, 'demo/facturo/logo.png', @u_bureau_numerique, NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 2 DAY);
SET @r = LAST_INSERT_ID();
UPDATE projects SET live_revision_id = @r, current_revision_id = @r WHERE id = @p;
INSERT INTO project_revision_texts (revision_id, lang, tagline, description, features) VALUES (@r, 'fr', 'Devis, factures et suivi des paiements pour les petites entreprises.', 'Facturo permet aux petites entreprises de créer devis et factures, de suivre les paiements reçus et d\'exporter un état mensuel pour le comptable. Les numéros de facture se suivent automatiquement.', 'Devis convertibles en facture
Suivi des paiements reçus
Export mensuel pour le comptable');
INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (@r, 'demo/facturo/shot-1.jpg', 1674, 1046, 1);
INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (@r, 'demo/facturo/shot-2.jpg', 1674, 1046, 2);
INSERT INTO project_stats_daily (project_id, day, views, favorites, clicks_web, clicks_android, clicks_ios) VALUES
  (@p, CURDATE() - INTERVAL 0 DAY, 30, 0, 1, 0, 0),
  (@p, CURDATE() - INTERVAL 1 DAY, 28, 1, 1, 0, 0);

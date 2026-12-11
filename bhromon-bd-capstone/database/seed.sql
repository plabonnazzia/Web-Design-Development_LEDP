-- Bhromon BD — SAMPLE DATA.
--
-- ============================================================================
-- Everything in this file is INVENTED for a practice project. The tours are not
-- real products, the prices are not real prices, and nobody can book any of it.
-- Every tour row has is_sample = 1, and the interface shows a SAMPLE DATA badge
-- wherever a tour appears. There are deliberately NO users, NO bookings and NO
-- reviews in this file: a seeded booking would be a fake booking.
--
-- Run with: php bin/init-db.php --fresh
-- ============================================================================
--
-- Replace this with your own content, or set is_sample = 0 on a tour you have
-- actually built. See docs/decisions.md.

PRAGMA foreign_keys = ON;

-- 8 divisions, in the order they should appear in the picker.

INSERT INTO divisions (slug, name, sort_order) VALUES
  ('dhaka', 'Dhaka', 1),
  ('chattogram', 'Chattogram', 2),
  ('khulna', 'Khulna', 3),
  ('sylhet', 'Sylhet', 4),
  ('rajshahi', 'Rajshahi', 5),
  ('barishal', 'Barishal', 6),
  ('rangpur', 'Rangpur', 7),
  ('mymensingh', 'Mymensingh', 8);

-- 11 sample tours. Prices are per person in whole taka, for the whole trip.

INSERT INTO tours (slug, title, division_id, summary, description, price, duration_days, duration_nights, max_guests, image, image_alt, highlights, itinerary, is_featured, is_sample, status, created_at, updated_at)
VALUES
  ('coxs-bazar-saint-martin', 'Cox''s Bazar & Saint Martin', (SELECT id FROM divisions WHERE slug = 'chattogram'), 'The long beach, the island at the end of it, and a boat ride in between.', 'Four days from the world''s longest natural sea beach to the coral island of Saint Martin and back. Two nights in Cox''s Bazar, one on the island, and enough free time to do nothing at all on the sand.', 12500, 4, 3, 12, 'img/tours/coxs-bazar-saint-martin.svg', 'Illustrated placeholder for Cox''s Bazar & Saint Martin', '["Himchari and Inani beach in one afternoon", "Sunset at the tip of Saint Martin", "Overnight in a sea-facing cottage", "Local seafood dinner on the last night"]', '[{"day": 1, "title": "Arrive in Cox''s Bazar", "body": "Check in, walk to Sugandha beach, dinner near Kalatali."}, {"day": 2, "title": "Himchari, Inani and the Burmese market", "body": "A slow day south of town; sunset from the hill at Himchari."}, {"day": 3, "title": "Ferry to Saint Martin", "body": "Cross in the morning, walk the island, night in a cottage."}, {"day": 4, "title": "Return and depart", "body": "Morning boat back, last stop at the beach, evening departure."}]', 1, 1, 'published', '2026-12-01 09:00:00', '2026-12-01 09:00:00');

INSERT INTO tours (slug, title, division_id, summary, description, price, duration_days, duration_nights, max_guests, image, image_alt, highlights, itinerary, is_featured, is_sample, status, created_at, updated_at)
VALUES
  ('sundarbans-mangrove-cruise', 'Sundarbans Mangrove Cruise', (SELECT id FROM divisions WHERE slug = 'khulna'), 'Two nights on the water in the largest mangrove forest on earth.', 'A small boat, a licensed guide, and three days inside the Sundarbans. Nothing is promised about wildlife — you may see deer, you may see only the trees — but the forest at dawn is the reason people come.', 15800, 3, 2, 12, 'img/tours/sundarbans-mangrove-cruise.svg', 'Illustrated placeholder for Sundarbans Mangrove Cruise', '["Dawn on the Passur river", "Karamjal mangrove walk", "Watchtower at Harbaria", "Fishing village stop at Mongla"]', '[{"day": 1, "title": "Sail from Khulna", "body": "Board at dawn, first anchor at Karamjal for the interpretive walk."}, {"day": 2, "title": "Deep into the forest", "body": "Harbaria watchtower, then a quiet afternoon at anchor for birdwatching."}, {"day": 3, "title": "Back to Khulna", "body": "Early sail with the tide, disembark after lunch."}]', 1, 1, 'published', '2026-12-01 09:00:00', '2026-12-01 09:00:00');

INSERT INTO tours (slug, title, division_id, summary, description, price, duration_days, duration_nights, max_guests, image, image_alt, highlights, itinerary, is_featured, is_sample, status, created_at, updated_at)
VALUES
  ('srimangal-tea-country', 'Srimangal Tea Country', (SELECT id FROM divisions WHERE slug = 'sylhet'), 'Tea gardens, a rainforest, and the seven-layer tea you have heard about.', 'Two days in the tea capital: an estate walk with a plucker, Lawachara rainforest, and a stop at the small stalls that sell seven-layer tea. Short, cheap, and the easiest first trip on this list.', 6900, 2, 1, 12, 'img/tours/srimangal-tea-country.svg', 'Illustrated placeholder for Srimangal Tea Country', '["Tea estate walk with a plucker", "Lawachara rainforest trail", "Seven-layer tea at a roadside stall", "Overnight in a garden bungalow"]', '[{"day": 1, "title": "Tea gardens and Lawachara", "body": "Estate walk in the morning, rainforest trail after lunch, tea stall at dusk."}, {"day": 2, "title": "Madhabpur lake and departure", "body": "Lake at sunrise, garden breakfast, midday departure."}]', 1, 1, 'published', '2026-12-01 09:00:00', '2026-12-01 09:00:00');

INSERT INTO tours (slug, title, division_id, summary, description, price, duration_days, duration_nights, max_guests, image, image_alt, highlights, itinerary, is_featured, is_sample, status, created_at, updated_at)
VALUES
  ('rangamati-kaptai-lake', 'Rangamati & Kaptai Lake', (SELECT id FROM divisions WHERE slug = 'chattogram'), 'A lake that swallowed villages, and the hills around what is left.', 'Three days around Kaptai lake: a boat to the hanging bridge, a Chakma village, and a ridge walk with the lake on one side and the border hills on the other.', 9200, 3, 2, 12, 'img/tours/rangamati-kaptai-lake.svg', 'Illustrated placeholder for Rangamati & Kaptai Lake', '["Full-day boat on Kaptai lake", "Hanging bridge at Rangamati", "Chakma village visit", "Sunrise from the ridge road"]', '[{"day": 1, "title": "Arrive and cross the lake", "body": "Drive from Chattogram, boat across, check in, sunset at the bridge."}, {"day": 2, "title": "Lake day", "body": "Long boat trip with a village stop and a swim where it is safe to swim."}, {"day": 3, "title": "Ridge road and return", "body": "Sunrise on the ridge, then the road back to Chattogram."}]', 0, 1, 'published', '2026-12-01 09:00:00', '2026-12-01 09:00:00');

INSERT INTO tours (slug, title, division_id, summary, description, price, duration_days, duration_nights, max_guests, image, image_alt, highlights, itinerary, is_featured, is_sample, status, created_at, updated_at)
VALUES
  ('bandarban-hill-trek', 'Bandarban Hill Trek', (SELECT id FROM divisions WHERE slug = 'chattogram'), 'Five days of walking between Bawm and Marma villages, with a guide who lives there.', 'The hardest trip on this list. Three nights in village homestays, one on a hilltop, and roughly five to six hours of walking a day. Fitness matters more than gear; if you are unsure, take the Rangamati trip instead.', 17500, 5, 4, 12, 'img/tours/bandarban-hill-trek.svg', 'Illustrated placeholder for Bandarban Hill Trek', '["Three village homestays", "Nilgiri and Chimbuk ridge", "Boga lake walk", "Guide from the Bawm community"]', '[{"day": 1, "title": "Bandarban town to Milonchhari", "body": "Short drive, then the first climb and the first homestay."}, {"day": 2, "title": "Milonchhari to Chimbuk", "body": "Ridge walking, tea stops, night on the ridge."}, {"day": 3, "title": "Chimbuk to Boga lake", "body": "The long day: seven hours, mostly downhill at the end."}, {"day": 4, "title": "Boga lake to Nilgiri", "body": "Up to the Nilgiri ridge for the sunset."}, {"day": 5, "title": "Descent and return", "body": "Walk out, drive back to Bandarban town by evening."}]', 0, 1, 'published', '2026-12-01 09:00:00', '2026-12-01 09:00:00');

INSERT INTO tours (slug, title, division_id, summary, description, price, duration_days, duration_nights, max_guests, image, image_alt, highlights, itinerary, is_featured, is_sample, status, created_at, updated_at)
VALUES
  ('mahasthangarh-paharpur', 'Mahasthangarh & Paharpur', (SELECT id FROM divisions WHERE slug = 'rajshahi'), 'Two of the oldest archaeological sites in the country, in one weekend.', 'A short heritage trip north: the ramparts at Mahasthangarh, the monastery at Paharpur, and a night in Bogura. Mostly walking on brick, so bring shoes you trust.', 6400, 2, 1, 12, 'img/tours/mahasthangarh-paharpur.svg', 'Illustrated placeholder for Mahasthangarh & Paharpur', '["Mahasthangarh ramparts and museum", "Somapura Mahavihara at Paharpur", "Night in Bogura", "Local doi and pitha stop"]', '[{"day": 1, "title": "Mahasthangarh", "body": "Drive north, walk the site, museum in the afternoon, night in Bogura."}, {"day": 2, "title": "Paharpur and return", "body": "Early start for Paharpur, monastery in the cool hours, return by evening."}]', 0, 1, 'published', '2026-12-01 09:00:00', '2026-12-01 09:00:00');

INSERT INTO tours (slug, title, division_id, summary, description, price, duration_days, duration_nights, max_guests, image, image_alt, highlights, itinerary, is_featured, is_sample, status, created_at, updated_at)
VALUES
  ('kuakata-sunrise-coast', 'Kuakata Sunrise Coast', (SELECT id FROM divisions WHERE slug = 'barishal'), 'The one beach where you can watch the sun rise and set over the same water.', 'Kuakata faces south, so both sunrise and sunset happen at the sea. Two days: the beach, the fishing village, and the red crab colony at Gangamati.', 5900, 2, 1, 12, 'img/tours/kuakata-sunrise-coast.svg', 'Illustrated placeholder for Kuakata Sunrise Coast', '["Sunrise and sunset from the same shore", "Gangamati mangrove walk", "Rakhain fishing village", "Crab curry on the beach road"]', '[{"day": 1, "title": "Arrive in Kuakata", "body": "Check in, beach in the afternoon, sunset from the west end."}, {"day": 2, "title": "Sunrise, village, departure", "body": "Sunrise at 06:00, Rakhain village, then the road home."}]', 0, 1, 'published', '2026-12-01 09:00:00', '2026-12-01 09:00:00');

INSERT INTO tours (slug, title, division_id, summary, description, price, duration_days, duration_nights, max_guests, image, image_alt, highlights, itinerary, is_featured, is_sample, status, created_at, updated_at)
VALUES
  ('tanguar-haor-wetland', 'Tanguar Haor Wetland', (SELECT id FROM divisions WHERE slug = 'sylhet'), 'A freshwater wetland that becomes an inland sea in the monsoon.', 'Two days on a boat in Sunamganj''s Tanguar Haor, with the water level deciding the route. In winter you walk between haors; in the monsoon you sail over them. The guide will tell you which one you are getting.', 7800, 2, 1, 12, 'img/tours/tanguar-haor-wetland.svg', 'Illustrated placeholder for Tanguar Haor Wetland', '["Two days on a country boat", "Watchtower at Niladri", "Tanguar Haor bird life", "Night at a village ghat"]', '[{"day": 1, "title": "Sunamganj to the haor", "body": "Board at Tahirpur, sail in, anchor for the night."}, {"day": 2, "title": "Niladri and return", "body": "Watchtower before sunrise, sail back, return to Sylhet."}]', 0, 1, 'published', '2026-12-01 09:00:00', '2026-12-01 09:00:00');

INSERT INTO tours (slug, title, division_id, summary, description, price, duration_days, duration_nights, max_guests, image, image_alt, highlights, itinerary, is_featured, is_sample, status, created_at, updated_at)
VALUES
  ('dhaka-old-city-walk', 'Dhaka Old City Walk', (SELECT id FROM divisions WHERE slug = 'dhaka'), 'One day, on foot, through the part of Dhaka that predates the traffic.', 'A walking day with a local guide: Ahsan Manzil, the Armenian church, the river ghats, and lunch at a biryani house that has been there longer than any of us.', 2500, 1, 0, 12, 'img/tours/dhaka-old-city-walk.svg', 'Illustrated placeholder for Dhaka Old City Walk', '["Ahsan Manzil", "Armenian church and the shankhari bazaar lanes", "Buriganga ghats by boat", "Biryani lunch included"]', '[{"day": 1, "title": "Old Dhaka on foot", "body": "Meet at 09:00, walk until late afternoon, two boat crossings, lunch included."}]', 0, 1, 'published', '2026-12-01 09:00:00', '2026-12-01 09:00:00');

INSERT INTO tours (slug, title, division_id, summary, description, price, duration_days, duration_nights, max_guests, image, image_alt, highlights, itinerary, is_featured, is_sample, status, created_at, updated_at)
VALUES
  ('rangpur-tajhat-teesta', 'Tajhat & the Teesta', (SELECT id FROM divisions WHERE slug = 'rangpur'), 'A palace, a river, and the quietest corner of the north.', 'Two days around Rangpur: the Tajhat palace museum, the Teesta barrage, and a countryside cycle ride that ends with tea. Very few visitors, which is the point.', 5500, 2, 1, 12, 'img/tours/rangpur-tajhat-teesta.svg', 'Illustrated placeholder for Tajhat & the Teesta', '["Tajhat palace museum", "Teesta barrage at sunset", "Countryside cycle ride", "Carmichael College grounds"]', '[{"day": 1, "title": "Rangpur town and Tajhat", "body": "Arrive, palace museum, evening at the town''s tea stalls."}, {"day": 2, "title": "Teesta and return", "body": "Barrage in the morning, cycle ride, afternoon departure."}]', 0, 1, 'published', '2026-12-01 09:00:00', '2026-12-01 09:00:00');

INSERT INTO tours (slug, title, division_id, summary, description, price, duration_days, duration_nights, max_guests, image, image_alt, highlights, itinerary, is_featured, is_sample, status, created_at, updated_at)
VALUES
  ('mymensingh-brahmaputra', 'Brahmaputra & Birishiri', (SELECT id FROM divisions WHERE slug = 'mymensingh'), 'The river bank at Mymensingh and the blue water at Birishiri.', 'Two days: the Brahmaputra riverbank and the agricultural university grounds in Mymensingh, then the drive to Birishiri for the blue-water lake and the Garo weaving villages.', 6200, 2, 1, 12, 'img/tours/mymensingh-brahmaputra.svg', 'Illustrated placeholder for Brahmaputra & Birishiri', '["Brahmaputra riverbank at dusk", "Birishiri blue water lake", "Garo weaving village", "Susong Durgapur hills"]', '[{"day": 1, "title": "Mymensingh riverbank", "body": "Arrive, walk the riverbank, university grounds, night in town."}, {"day": 2, "title": "Birishiri and return", "body": "Drive to Birishiri, lake and villages, return by evening."}]', 0, 1, 'published', '2026-12-01 09:00:00', '2026-12-01 09:00:00');

-- Two gallery images per tour. Both are self-made SVGs committed in
-- public/assets/img: a photo-shaped gradient and the division card. Replace them
-- with your own photographs (see docs/decisions.md for the licence rules).

INSERT INTO tour_images (tour_id, path, alt, sort_order) VALUES
  ((SELECT id FROM tours WHERE slug = 'coxs-bazar-saint-martin'), 'img/tours/coxs-bazar-saint-martin.svg', 'Cox''s Bazar & Saint Martin — illustrated placeholder', 1),
  ((SELECT id FROM tours WHERE slug = 'coxs-bazar-saint-martin'), 'img/div/chattogram.svg', 'Chattogram division — illustrated placeholder', 2),
  ((SELECT id FROM tours WHERE slug = 'sundarbans-mangrove-cruise'), 'img/tours/sundarbans-mangrove-cruise.svg', 'Sundarbans Mangrove Cruise — illustrated placeholder', 1),
  ((SELECT id FROM tours WHERE slug = 'sundarbans-mangrove-cruise'), 'img/div/khulna.svg', 'Khulna division — illustrated placeholder', 2),
  ((SELECT id FROM tours WHERE slug = 'srimangal-tea-country'), 'img/tours/srimangal-tea-country.svg', 'Srimangal Tea Country — illustrated placeholder', 1),
  ((SELECT id FROM tours WHERE slug = 'srimangal-tea-country'), 'img/div/sylhet.svg', 'Sylhet division — illustrated placeholder', 2),
  ((SELECT id FROM tours WHERE slug = 'rangamati-kaptai-lake'), 'img/tours/rangamati-kaptai-lake.svg', 'Rangamati & Kaptai Lake — illustrated placeholder', 1),
  ((SELECT id FROM tours WHERE slug = 'rangamati-kaptai-lake'), 'img/div/chattogram.svg', 'Chattogram division — illustrated placeholder', 2),
  ((SELECT id FROM tours WHERE slug = 'bandarban-hill-trek'), 'img/tours/bandarban-hill-trek.svg', 'Bandarban Hill Trek — illustrated placeholder', 1),
  ((SELECT id FROM tours WHERE slug = 'bandarban-hill-trek'), 'img/div/chattogram.svg', 'Chattogram division — illustrated placeholder', 2),
  ((SELECT id FROM tours WHERE slug = 'mahasthangarh-paharpur'), 'img/tours/mahasthangarh-paharpur.svg', 'Mahasthangarh & Paharpur — illustrated placeholder', 1),
  ((SELECT id FROM tours WHERE slug = 'mahasthangarh-paharpur'), 'img/div/rajshahi.svg', 'Rajshahi division — illustrated placeholder', 2),
  ((SELECT id FROM tours WHERE slug = 'kuakata-sunrise-coast'), 'img/tours/kuakata-sunrise-coast.svg', 'Kuakata Sunrise Coast — illustrated placeholder', 1),
  ((SELECT id FROM tours WHERE slug = 'kuakata-sunrise-coast'), 'img/div/barishal.svg', 'Barishal division — illustrated placeholder', 2),
  ((SELECT id FROM tours WHERE slug = 'tanguar-haor-wetland'), 'img/tours/tanguar-haor-wetland.svg', 'Tanguar Haor Wetland — illustrated placeholder', 1),
  ((SELECT id FROM tours WHERE slug = 'tanguar-haor-wetland'), 'img/div/sylhet.svg', 'Sylhet division — illustrated placeholder', 2),
  ((SELECT id FROM tours WHERE slug = 'dhaka-old-city-walk'), 'img/tours/dhaka-old-city-walk.svg', 'Dhaka Old City Walk — illustrated placeholder', 1),
  ((SELECT id FROM tours WHERE slug = 'dhaka-old-city-walk'), 'img/div/dhaka.svg', 'Dhaka division — illustrated placeholder', 2),
  ((SELECT id FROM tours WHERE slug = 'rangpur-tajhat-teesta'), 'img/tours/rangpur-tajhat-teesta.svg', 'Tajhat & the Teesta — illustrated placeholder', 1),
  ((SELECT id FROM tours WHERE slug = 'rangpur-tajhat-teesta'), 'img/div/rangpur.svg', 'Rangpur division — illustrated placeholder', 2),
  ((SELECT id FROM tours WHERE slug = 'mymensingh-brahmaputra'), 'img/tours/mymensingh-brahmaputra.svg', 'Brahmaputra & Birishiri — illustrated placeholder', 1),
  ((SELECT id FROM tours WHERE slug = 'mymensingh-brahmaputra'), 'img/div/mymensingh.svg', 'Mymensingh division — illustrated placeholder', 2);

-- End of sample data.

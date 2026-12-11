-- Bhromon BD — schema.
--
-- SQLite. Run with: php bin/init-db.php --fresh
-- Every table is created here and nowhere else; there are no migrations,
-- because there is no deployed database to migrate.
--
-- Conventions:
--   * money is stored as whole taka in an INTEGER (no decimals, no floats)
--   * timestamps are TEXT in 'YYYY-MM-DD HH:00:00' form, Asia/Dhaka
--   * enums are CHECK constraints, so a bad status cannot be stored at all
--   * lists (highlights, itinerary) are JSON in a TEXT column — see
--     docs/decisions.md for why they are not tables

PRAGMA foreign_keys = ON;

-- ---------------------------------------------------------------------------
-- accounts
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    name          TEXT    NOT NULL,
    email         TEXT    NOT NULL,
    password_hash TEXT    NOT NULL,
    phone         TEXT    NOT NULL DEFAULT '',
    role          TEXT    NOT NULL DEFAULT 'user' CHECK (role IN ('user', 'admin')),
    created_at    TEXT    NOT NULL,
    updated_at    TEXT    NOT NULL DEFAULT '1970-01-01 00:00:00'
);

-- One account per address. The application also checks before inserting; this
-- is the constraint that makes it true even if the check is ever skipped.
CREATE UNIQUE INDEX IF NOT EXISTS users_email_unique ON users (email);

-- ---------------------------------------------------------------------------
-- catalogue
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS divisions (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    slug       TEXT    NOT NULL,
    name       TEXT    NOT NULL,
    sort_order INTEGER NOT NULL DEFAULT 0
);

CREATE UNIQUE INDEX IF NOT EXISTS divisions_slug_unique ON divisions (slug);

CREATE TABLE IF NOT EXISTS tours (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    slug           TEXT    NOT NULL,
    title          TEXT    NOT NULL,
    division_id    INTEGER NOT NULL REFERENCES divisions (id) ON DELETE RESTRICT,
    summary        TEXT    NOT NULL DEFAULT '',
    description    TEXT    NOT NULL DEFAULT '',
    price          INTEGER NOT NULL CHECK (price >= 0),
    duration_days  INTEGER NOT NULL CHECK (duration_days >= 1),
    duration_nights INTEGER NOT NULL DEFAULT 0,
    max_guests     INTEGER NOT NULL DEFAULT 12 CHECK (max_guests BETWEEN 1 AND 12),
    image          TEXT    NOT NULL DEFAULT '',
    image_alt      TEXT    NOT NULL DEFAULT '',
    highlights     TEXT    NOT NULL DEFAULT '[]',
    itinerary      TEXT    NOT NULL DEFAULT '[]',
    is_featured    INTEGER NOT NULL DEFAULT 0 CHECK (is_featured IN (0, 1)),
    -- 1 means "invented for this practice project". The UI shows a SAMPLE DATA
    -- badge whenever this is set, so nobody can mistake it for a real product.
    is_sample      INTEGER NOT NULL DEFAULT 1 CHECK (is_sample IN (0, 1)),
    status         TEXT    NOT NULL DEFAULT 'draft' CHECK (status IN ('draft', 'published')),
    created_at     TEXT    NOT NULL,
    updated_at     TEXT    NOT NULL DEFAULT '1970-01-01 00:00:00'
);

CREATE UNIQUE INDEX IF NOT EXISTS tours_slug_unique ON tours (slug);
CREATE INDEX IF NOT EXISTS tours_division ON tours (division_id);
CREATE INDEX IF NOT EXISTS tours_status_price ON tours (status, price);
CREATE INDEX IF NOT EXISTS tours_featured ON tours (is_featured);

CREATE TABLE IF NOT EXISTS tour_images (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    tour_id    INTEGER NOT NULL REFERENCES tours (id) ON DELETE CASCADE,
    path       TEXT    NOT NULL,
    alt        TEXT    NOT NULL DEFAULT '',
    sort_order INTEGER NOT NULL DEFAULT 0
);

CREATE INDEX IF NOT EXISTS tour_images_tour ON tour_images (tour_id, sort_order);

-- ---------------------------------------------------------------------------
-- customer activity
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS wishlist (
    user_id    INTEGER NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    tour_id    INTEGER NOT NULL REFERENCES tours (id) ON DELETE CASCADE,
    created_at TEXT    NOT NULL,
    PRIMARY KEY (user_id, tour_id)
);

CREATE TABLE IF NOT EXISTS bookings (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    reference      TEXT    NOT NULL,
    tour_id        INTEGER NOT NULL REFERENCES tours (id) ON DELETE RESTRICT,
    user_id        INTEGER NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    guests         INTEGER NOT NULL CHECK (guests BETWEEN 1 AND 12),
    -- The price at the time of booking, kept next to the total: if the tour's
    -- price changes later, the booking still says what was agreed.
    unit_price     INTEGER NOT NULL CHECK (unit_price >= 0),
    total_price    INTEGER NOT NULL CHECK (total_price >= 0),
    travel_date    TEXT    NOT NULL,
    customer_name  TEXT    NOT NULL,
    customer_email TEXT    NOT NULL,
    customer_phone TEXT    NOT NULL,
    notes          TEXT    NOT NULL DEFAULT '',
    -- There is no `paid` status: no payment is taken anywhere in this project.
    status         TEXT    NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'confirmed', 'cancelled')),
    created_at     TEXT    NOT NULL,
    updated_at     TEXT    NOT NULL DEFAULT '1970-01-01 00:00:00'
);

CREATE UNIQUE INDEX IF NOT EXISTS bookings_reference_unique ON bookings (reference);
CREATE INDEX IF NOT EXISTS bookings_user ON bookings (user_id, created_at);
CREATE INDEX IF NOT EXISTS bookings_status ON bookings (status);

CREATE TABLE IF NOT EXISTS contact_messages (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    name       TEXT    NOT NULL,
    email      TEXT    NOT NULL,
    subject    TEXT    NOT NULL,
    message    TEXT    NOT NULL,
    status     TEXT    NOT NULL DEFAULT 'new' CHECK (status IN ('new', 'read', 'archived')),
    created_at TEXT    NOT NULL
);

CREATE INDEX IF NOT EXISTS contact_status ON contact_messages (status, created_at);

-- ---------------------------------------------------------------------------
-- login rate limiting
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS login_attempts (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    email        TEXT NOT NULL,
    ip           TEXT NOT NULL,
    attempted_at TEXT NOT NULL
);

CREATE INDEX IF NOT EXISTS login_attempts_lookup ON login_attempts (email, ip, attempted_at);

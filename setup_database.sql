-- PostgreSQL setup for DTR system

CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS records (
    id SERIAL PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    record_date DATE NOT NULL,
    time_in TIME,
    time_out TIME,
    hours_worked NUMERIC(5,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT unique_user_date UNIQUE (username, record_date)
);

CREATE TABLE IF NOT EXISTS target_hours (
    id SERIAL PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    target_hours NUMERIC(10,2) DEFAULT 480,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE OR REPLACE FUNCTION set_updated_at()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_records_updated_at ON records;
CREATE TRIGGER trg_records_updated_at
BEFORE UPDATE ON records
FOR EACH ROW
EXECUTE FUNCTION set_updated_at();

DROP TRIGGER IF EXISTS trg_target_hours_updated_at ON target_hours;
CREATE TRIGGER trg_target_hours_updated_at
BEFORE UPDATE ON target_hours
FOR EACH ROW
EXECUTE FUNCTION set_updated_at();

INSERT INTO users (username, password)
VALUES ('bonn', 'bonn')
ON CONFLICT (username) DO NOTHING;
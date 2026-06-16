-- Runs once when the Postgres data directory is first initialised.
-- The primary "notifications" database is created from POSTGRES_DB; here we add
-- the dedicated database used by the automated test-suite.
CREATE DATABASE notifications_test;

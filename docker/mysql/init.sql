-- Runs once, on the first start of an empty database volume.
-- The tests use their own database, delta_test (Symfony adds "_test" to the name in the test environment), which the
-- application user creates and drops on every run.
GRANT ALL PRIVILEGES ON `delta\_test`.* TO 'delta'@'%';

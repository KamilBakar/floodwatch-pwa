-- KV6025 Flood Preparedness App: sample data
-- Run AFTER schema.sql (schema.sql drops and recreates both tables).
-- Station IDs/names/rivers come from the EA Flood Monitoring API
-- (stations?lat=54.97&long=-1.61&dist=10), checked in Postman on 29 Dec 2026.

USE floodwatch;

INSERT INTO locations (id, station_id, station_name, river_name, notes) VALUES
(1, '023016', 'Crag Hall',     'Ouse Burn',     'Home area, Gosforth. Check level before heavy rain.'),
(2, '023007', 'Rowlands Gill', 'River Derwent', 'Family nearby. Road by the river floods first.'),
(3, '023042', 'Tanfield',      'River Team',    NULL),
(4, '023018', 'Woolsington',   'Ouse Burn',     'Near the airport side of the burn.');

INSERT INTO preparedness_actions (location_id, title, description, status, priority, due_date) VALUES
(1, 'Pack an emergency kit',        'Torch, batteries, first aid, water, important documents.', 'Pending',   'High',   '2027-01-05'),
(1, 'Sign up for flood warnings',   'Register on the Environment Agency warnings service.',     'Completed', 'Medium', '2026-12-20'),
(1, 'Move valuables upstairs',      NULL,                                                       'Pending',   'Medium', NULL),
(2, 'Plan an evacuation route',     'Agree a route and a meeting point with family.',           'Pending',   'High',   '2027-01-10'),
(2, 'Check home insurance',         'Confirm flood cover is included.',                         'Pending',   'Low',    '2027-02-01'),
(3, 'Photograph property',          'For insurance records.',                                   'Completed', 'Low',    '2026-12-15');

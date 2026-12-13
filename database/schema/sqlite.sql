CREATE TABLE `attendees` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `firstname` varchar(45) NOT NULL,
  `lastname` varchar(45) NOT NULL,
  `username` varchar(45) NOT NULL,
  `email` varchar(255) NOT NULL,
  `registration_code` varchar(6) NOT NULL,
  `login_token` varchar(255) DEFAULT NULL
);
CREATE TABLE `channels` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `event_id` int(11) NOT NULL,
  `name` varchar(45) DEFAULT NULL
,
FOREIGN KEY (`event_id`) REFERENCES `events` (`id`));
CREATE TABLE `events` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `organizer_id` int(11) NOT NULL,
  `name` varchar(45) DEFAULT NULL,
  `slug` varchar(45) DEFAULT NULL,
  `date` date DEFAULT NULL
,
FOREIGN KEY (`organizer_id`) REFERENCES `organizers` (`id`));
CREATE TABLE `event_tickets` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `event_id` int(11) NOT NULL,
  `name` varchar(45) DEFAULT NULL,
  `cost` decimal(9,2) DEFAULT NULL,
  `special_validity` varchar(255) DEFAULT NULL
,
FOREIGN KEY (`event_id`) REFERENCES `events` (`id`));
CREATE TABLE `organizers` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `name` varchar(45) NOT NULL,
  `slug` varchar(45) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL
);
CREATE TABLE `registrations` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `attendee_id` int(11) NOT NULL,
  `ticket_id` int(11) NOT NULL,
  `registration_time` datetime DEFAULT NULL
,
FOREIGN KEY (`attendee_id`) REFERENCES `attendees` (`id`),
FOREIGN KEY (`ticket_id`) REFERENCES `event_tickets` (`id`));
CREATE TABLE `rooms` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `channel_id` int(11) NOT NULL,
  `name` varchar(45) DEFAULT NULL,
  `capacity` int(11) DEFAULT NULL
,
FOREIGN KEY (`channel_id`) REFERENCES `channels` (`id`));
CREATE TABLE `sessions` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `room_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` mediumtext,
  `speaker` varchar(45) DEFAULT NULL,
  `start` datetime NOT NULL,
  `end` datetime NOT NULL,
  `type` varchar(8) CHECK (`type` IN ('talk','workshop')) NOT NULL,
  `cost` decimal(9,2) DEFAULT NULL
,
FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`));
CREATE TABLE `session_registrations` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `registration_id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL
,
FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`),
FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`));

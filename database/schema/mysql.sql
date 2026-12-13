CREATE TABLE `attendees` (
  `id` int(11) PRIMARY KEY NOT NULL AUTO_INCREMENT,
  `firstname` varchar(45) NOT NULL,
  `lastname` varchar(45) NOT NULL,
  `username` varchar(45) NOT NULL,
  `email` varchar(255) NOT NULL,
  `registration_code` varchar(6) NOT NULL,
  `login_token` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `channels` (
  `id` int(11) PRIMARY KEY NOT NULL AUTO_INCREMENT,
  `event_id` int(11) NOT NULL,
  `name` varchar(45) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `events` (
  `id` int(11) PRIMARY KEY NOT NULL AUTO_INCREMENT,
  `organizer_id` int(11) NOT NULL,
  `name` varchar(45) DEFAULT NULL,
  `slug` varchar(45) DEFAULT NULL,
  `date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `event_tickets` (
  `id` int(11) PRIMARY KEY NOT NULL AUTO_INCREMENT,
  `event_id` int(11) NOT NULL,
  `name` varchar(45) DEFAULT NULL,
  `cost` decimal(9,2) DEFAULT NULL,
  `special_validity` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `organizers` (
  `id` int(11) PRIMARY KEY NOT NULL AUTO_INCREMENT,
  `name` varchar(45) NOT NULL,
  `slug` varchar(45) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `registrations` (
  `id` int(11) PRIMARY KEY NOT NULL AUTO_INCREMENT,
  `attendee_id` int(11) NOT NULL,
  `ticket_id` int(11) NOT NULL,
  `registration_time` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `rooms` (
  `id` int(11) PRIMARY KEY NOT NULL AUTO_INCREMENT,
  `channel_id` int(11) NOT NULL,
  `name` varchar(45) DEFAULT NULL,
  `capacity` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `sessions` (
  `id` int(11) PRIMARY KEY NOT NULL AUTO_INCREMENT,
  `room_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` mediumtext,
  `speaker` varchar(45) DEFAULT NULL,
  `start` datetime NOT NULL,
  `end` datetime NOT NULL,
  `type` enum('talk','workshop') NOT NULL,
  `cost` decimal(9,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `session_registrations` (
  `id` int(11) PRIMARY KEY NOT NULL AUTO_INCREMENT,
  `registration_id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
ALTER TABLE `channels`
  ADD KEY `fk_channels_events1_idx` (`event_id`);
ALTER TABLE `events`
  ADD KEY `fk_events_organizers1_idx` (`organizer_id`);
ALTER TABLE `event_tickets`
  ADD KEY `fk_tickets_events_idx` (`event_id`);
ALTER TABLE `registrations`
  ADD KEY `fk_registrations_attendees1_idx` (`attendee_id`),
  ADD KEY `fk_registrations_tickets1_idx` (`ticket_id`);
ALTER TABLE `rooms`
  ADD KEY `fk_rooms_channels1_idx` (`channel_id`);
ALTER TABLE `sessions`
  ADD KEY `fk_sessions_rooms1_idx` (`room_id`);
ALTER TABLE `session_registrations`
  ADD KEY `fk_registrations_has_sessions_sessions1_idx` (`session_id`),
  ADD KEY `fk_registrations_has_sessions_registrations1_idx` (`registration_id`);
ALTER TABLE `channels`
  ADD CONSTRAINT `fk_channels_events1` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE NO ACTION ON UPDATE NO ACTION;
ALTER TABLE `events`
  ADD CONSTRAINT `fk_events_organizers1` FOREIGN KEY (`organizer_id`) REFERENCES `organizers` (`id`) ON DELETE NO ACTION ON UPDATE NO ACTION;
ALTER TABLE `event_tickets`
  ADD CONSTRAINT `fk_tickets_events` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE NO ACTION ON UPDATE NO ACTION;
ALTER TABLE `registrations`
  ADD CONSTRAINT `fk_registrations_attendees1` FOREIGN KEY (`attendee_id`) REFERENCES `attendees` (`id`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `fk_registrations_tickets1` FOREIGN KEY (`ticket_id`) REFERENCES `event_tickets` (`id`) ON DELETE NO ACTION ON UPDATE NO ACTION;
ALTER TABLE `rooms`
  ADD CONSTRAINT `fk_rooms_channels1` FOREIGN KEY (`channel_id`) REFERENCES `channels` (`id`) ON DELETE NO ACTION ON UPDATE NO ACTION;
ALTER TABLE `sessions`
  ADD CONSTRAINT `fk_sessions_rooms1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE NO ACTION ON UPDATE NO ACTION;
ALTER TABLE `session_registrations`
  ADD CONSTRAINT `fk_registrations_has_sessions_registrations1` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `fk_registrations_has_sessions_sessions1` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`id`) ON DELETE NO ACTION ON UPDATE NO ACTION;

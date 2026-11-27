-- Evolution: The Origin of Species. Database model. See docs/spec/05-architecture.md.
-- Only dynamic data lives here. Static data (card list, trait rules) lives in PHP.
-- Do not store translatable text here. Store ids.

-- Cards, managed by the BGA Deck component ($this->bga->deckFactory->createDeck('card')).
-- card_type     = card id from the card data (for example 'swimming', 'parasite__fat_tissue').
-- card_type_arg = unused (0).
-- card_location = 'deck' | 'hand' | 'animal' | 'trait' | 'discard'.
-- card_location_arg = player id for 'hand', 'discard' and 'animal'. Animal id for 'trait'. Order in 'deck'.
CREATE TABLE IF NOT EXISTS `card` (
  `card_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `card_type` varchar(48) NOT NULL,
  `card_type_arg` int(11) NOT NULL,
  `card_location` varchar(16) NOT NULL,
  `card_location_arg` int(11) NOT NULL,
  PRIMARY KEY (`card_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1;

-- Animals on the table. animal_id is the id of the card played as an animal.
-- A row is deleted when the animal dies. Its cards move to the owner's discard pile.
CREATE TABLE IF NOT EXISTS `animal` (
  `animal_id` int(10) unsigned NOT NULL,
  `owner_id` int(10) unsigned NOT NULL,
  `position` int(11) NOT NULL,
  `red` int(11) NOT NULL DEFAULT 0,
  `blue` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`animal_id`),
  KEY `owner_id` (`owner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Single traits played on one animal. trait_card_id is the id of the card.
-- face    = 'top' or 'bottom'. The chosen side. The client rotates the card for 'bottom'.
-- used    = 1 if used this turn (Carnivorous, Piracy, Hibernation, Mimicry). Reset in the draw phase.
-- last_used_turn = turn number of the last use. Needed for Hibernation. NULL if never used.
-- fat     = 1 if this Fat Tissue holds a fat token.
CREATE TABLE IF NOT EXISTS `animal_trait` (
  `trait_card_id` int(10) unsigned NOT NULL,
  `animal_id` int(10) unsigned NOT NULL,
  `trait_id` varchar(32) NOT NULL,
  `face` varchar(6) NOT NULL,
  `used` tinyint(1) NOT NULL DEFAULT 0,
  `last_used_turn` int(11) DEFAULT NULL,
  `fat` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`trait_card_id`),
  KEY `animal_id` (`animal_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Pairwise traits (Communication, Cooperation, Symbiosis) played between two animals.
-- animal_a is the symbiont for Symbiosis.
CREATE TABLE IF NOT EXISTS `trait_link` (
  `trait_card_id` int(10) unsigned NOT NULL,
  `animal_a` int(10) unsigned NOT NULL,
  `animal_b` int(10) unsigned NOT NULL,
  `trait_id` varchar(32) NOT NULL,
  `face` varchar(6) NOT NULL,
  PRIMARY KEY (`trait_card_id`),
  KEY `animal_a` (`animal_a`),
  KEY `animal_b` (`animal_b`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Extensions active in this game. Saved at setup so a running game never changes.
CREATE TABLE IF NOT EXISTS `active_extension` (
  `extension_id` varchar(32) NOT NULL,
  PRIMARY KEY (`extension_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Not created yet: analytics_event (docs/spec/09-analytics.md).
-- Wait for the answer from BGA (docs/spec/open-questions.md, item 23).

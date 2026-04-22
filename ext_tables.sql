CREATE TABLE tx_rate_limiting_log (
	ip varchar(255) default '' not null,
	timestamp int(11) default 0 not null,
	time datetime,
	domain text,
	query text,
	user_agent text,

	KEY ip (ip)
);

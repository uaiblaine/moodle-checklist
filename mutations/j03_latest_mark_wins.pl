my $old = <<'OLD';
, (int)$check->teachertimestamp];
OLD
chop $old;
my $new = <<'NEW';
];
NEW
chop $new;
s/\Q$old\E/$new/ or die "J03 did not match";

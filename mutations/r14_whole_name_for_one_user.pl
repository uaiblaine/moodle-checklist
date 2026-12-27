my $old = <<'OLD';
"SELECT u.id {$namesql->selects} FROM {user} u WHERE u.id = ?"
OLD
chop $old;
my $new = <<'NEW';
"SELECT u.id, u.firstname, u.lastname FROM {user} u WHERE u.id = ?"
NEW
chop $new;
s/\Q$old\E/$new/ or die "R14 did not match";

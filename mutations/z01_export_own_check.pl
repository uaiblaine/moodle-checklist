my $old = <<'OLD';
ON cc.item = ci.id AND cc.userid = :userid1
OLD
chop $old;
my $new = <<'NEW';
ON cc.item = ci.id AND (cc.userid = :userid1 OR 1 = 1)
NEW
chop $new;
s/\Q$old\E/$new/ or die "Z01 did not match";

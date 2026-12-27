my $old = <<'OLD';
WHERE ccn.userid = :userid

OLD
chop $old;
my $new = <<'NEW';
WHERE ccn.userid = :userid AND 1 = 0

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y04 did not match";

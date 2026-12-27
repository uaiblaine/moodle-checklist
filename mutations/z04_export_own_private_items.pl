my $old = <<'OLD';
AND (ci.userid = :userid4

OLD
chop $old;
my $new = <<'NEW';
AND ((ci.userid <> 0 OR ci.userid = :userid4)

NEW
chop $new;
s/\Q$old\E/$new/ or die "Z04 did not match";

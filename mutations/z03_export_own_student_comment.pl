my $old = <<'OLD';
cs.usermodified = :userid3
OLD
chop $old;
my $new = <<'NEW';
(cs.usermodified = :userid3 OR 1 = 1)
NEW
chop $new;
s/\Q$old\E/$new/ or die "Z03 did not match";

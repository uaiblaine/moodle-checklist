my $old = <<'OLD';
ccm.userid = :userid2
OLD
chop $old;
my $new = <<'NEW';
(ccm.userid = :userid2 OR 1 = 1)
NEW
chop $new;
s/\Q$old\E/$new/ or die "Z02 did not match";

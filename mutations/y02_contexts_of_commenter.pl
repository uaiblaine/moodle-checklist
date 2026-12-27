my $old = <<'OLD';
WHERE ccm.commentby = :userid

OLD
chop $old;
my $new = <<'NEW';
WHERE ccm.commentby = :userid AND 1 = 0

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y02 did not match";

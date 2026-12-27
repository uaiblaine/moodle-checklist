my $old = <<'OLD';
AND ccm.commentby = :userid
                 ORDER
OLD
chop $old;
my $new = <<'NEW';
AND (ccm.commentby = :userid OR 1 = 1)
                 ORDER
NEW
chop $new;
s/\Q$old\E/$new/ or die "Z07 did not match";

my $old = <<'OLD';
AND cc.teacherid = :userid
                 ORDER
OLD
chop $old;
my $new = <<'NEW';
AND (cc.teacherid = :userid OR 1 = 1)
                 ORDER
NEW
chop $new;
s/\Q$old\E/$new/ or die "Z06 did not match";

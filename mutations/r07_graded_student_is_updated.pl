my $old = <<'OLD';
AND gg.userid = u.id AND gg.rawgrade IS NOT NULL
OLD
chop $old;
my $new = <<'NEW';
AND gg.userid = u.id AND 1 = 0
NEW
chop $new;
s/\Q$old\E/$new/ or die "R07 did not match";

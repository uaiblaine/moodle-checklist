my $old = <<'OLD';
WHERE cc.teacherid = :userid

OLD
chop $old;
my $new = <<'NEW';
WHERE cc.teacherid = :userid AND 1 = 0

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y01 did not match";

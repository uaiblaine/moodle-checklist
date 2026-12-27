my $old = <<'OLD';
WHERE cs.usermodified = :userid

OLD
chop $old;
my $new = <<'NEW';
WHERE cs.usermodified = :userid AND 1 = 0

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y03 did not match";

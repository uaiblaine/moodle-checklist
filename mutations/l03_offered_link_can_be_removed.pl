my $old = <<'OLD';
!$linkcourseid && $currentcourseid && !array_key_exists($currentcourseid, $courses)
OLD
chop $old;
my $new = <<'NEW';
!$linkcourseid && $currentcourseid
NEW
chop $new;
s/\Q$old\E/$new/ or die "L03 did not match";

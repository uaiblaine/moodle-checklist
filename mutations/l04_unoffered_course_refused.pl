my $old = <<'OLD';
!array_key_exists($linkcourseid, $courses)) {
                $linkcourseid = null;
OLD
chop $old;
my $new = <<'NEW';
!array_key_exists($linkcourseid, $courses)) {
                $linkcourseid = $linkcourseid;
NEW
chop $new;
s/\Q$old\E/$new/ or die "L04 did not match";

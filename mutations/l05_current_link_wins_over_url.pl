my $old = <<'OLD';
$linkcourseid && $linkcourseid != $currentcourseid && !array_key_exists
OLD
chop $old;
my $new = <<'NEW';
$linkcourseid && !array_key_exists
NEW
chop $new;
s/\Q$old\E/$new/ or die "L05 did not match";

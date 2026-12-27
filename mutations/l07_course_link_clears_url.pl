my $old = <<'OLD';
$linkurl = null; // If the courseid is valid, then the url should be blank.
OLD
chop $old;
my $new = <<'NEW';
// Kept.
NEW
chop $new;
s/\Q$old\E/$new/ or die "L07 did not match";

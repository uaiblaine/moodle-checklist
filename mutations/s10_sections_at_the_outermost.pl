my $old = <<'OLD';
$starts = $item->is_heading() && $item->indent == $outermost;
OLD
chop $old;
my $new = <<'NEW';
$starts = $item->is_heading();
NEW
chop $new;
s/\Q$old\E/$new/ or die "S10 did not match";

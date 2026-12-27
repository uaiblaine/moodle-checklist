my $old = <<'OLD';
if ($item->is_shown($groupings)) {
                            $itemids[] = $item->id;
OLD
chop $old;
my $new = <<'NEW';
if (true) {
                            $itemids[] = $item->id;
NEW
chop $new;
s/\Q$old\E/$new/ or die "V07 did not match";

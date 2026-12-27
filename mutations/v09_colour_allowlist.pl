my $old = <<'OLD';
'colour' => in_array($item->colour, ['red', 'orange', 'green', 'purple']) ? $item->colour : 'black',
OLD
chop $old;
my $new = <<'NEW';
'colour' => $item->colour,
NEW
chop $new;
s/\Q$old\E/$new/ or die "V09 did not match";

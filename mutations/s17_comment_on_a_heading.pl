my $old = <<'OLD';

                && (!$item->is_heading() || $text !== ''),
OLD
chop $old;
my $new = <<'NEW';
,
NEW
chop $new;
s/\Q$old\E/$new/ or die "S17 did not match";

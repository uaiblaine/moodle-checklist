my $old = <<'OLD';
        if ($text === '') {
            return ''; //
OLD
chop $old;
my $new = <<'NEW';
        if (false) {
            return ''; //
NEW
chop $new;
s/\Q$old\E/$new/ or die "S21 did not match";

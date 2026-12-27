my $old = <<'OLD';
{{ CONTENT_OTHERDATA.items['<% itemid %>'].comment.commentbyname }}
OLD
chop $old;
my $new = <<'NEW';
<% commentbyname %>
NEW
chop $new;
s/\Q$old\E/$new/ or die "H did not match";
